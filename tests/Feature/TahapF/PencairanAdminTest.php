<?php

namespace Tests\Feature\TahapF;

use App\Models\Business;
use App\Models\PencairanDana;
use App\Support\AlurPencairan;
use App\Support\BerkasPrivat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PencairanAdminTest extends TestCase
{
    use DataPencairan, RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->siapkanPencairan();
        $this->actingAs($this->admin);
    }

    private function tab(string $tab): TestResponse
    {
        return $this->get(route('admin.pencairan.index', ['tab' => $tab]));
    }

    private function catat(PencairanDana $p, array $ubah = []): TestResponse
    {
        return $this->from(route('admin.pencairan.index', ['tab' => 'diproses']))->post(route('admin.pencairan.transfer', $p), [
            'tanggal_transfer' => '2026-12-23', 'nomor_referensi' => 'REF-77', ...$ubah,
        ]);
    }

    private function bukti(string $nama = 'bukti.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, self::PDF);
    }

    public function test_tab_diajukan_menampilkan_data_lengkap_dan_pesanan_pembentuk(): void
    {
        $o = $this->pesanan(100000);
        $tertahan = $this->pesanan(70000, ['selesai_at' => now()]);
        $this->ajukan(60000);

        $this->tab('diajukan')->assertOk()->assertSee('Kopi Uji Coba')->assertSee('Andi Prasetyo')->assertSee('+6281234567890')
            ->assertSee('Rp 60.000')->assertSee('Rp 40.000')->assertSee(self::REKENING)->assertSee($o->order_number)->assertDontSee($tertahan->order_number)
            ->assertSee('Transfer hanya setelah statusnya Diproses')->assertDontSee('Uangnya belum saya transfer');
        $this->tab('diproses')->assertOk()->assertDontSee(self::REKENING);
    }

    public function test_alur_lengkap_dari_halaman(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(60000);
        $this->post(route('admin.pencairan.proses', $p))->assertSessionHas('success');
        $this->tab('diproses')->assertSee(self::REKENING)->assertSee('Uangnya belum saya transfer');
        $this->catat($p, ['bukti_transfer' => $this->bukti(), 'catatan_admin' => 'Lewat m-banking'])->assertSessionHas('success');

        $p->refresh();
        $this->assertSame(['ditransfer', 'REF-77', 'Lewat m-banking', $this->admin->id], [$p->status, $p->nomor_referensi, $p->catatan_admin, $p->diselesaikan_oleh]);
        $this->tab('riwayat')->assertSee('REF-77')->assertSee('•••• 5432')->assertDontSee(self::REKENING);
    }

    public function test_penolakan_wajib_beralasan(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(60000);
        $this->post(route('admin.pencairan.tolak', $p), ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->post(route('admin.pencairan.tolak', $p), ['alasan' => 'Nama rekening berbeda'])->assertSessionHas('success');
        $this->assertSame('ditolak', $p->fresh()->status);
    }

    public function test_menolak_yang_diproses_wajib_centang_di_server(): void
    {
        $this->pesanan(100000);
        $p = $this->diproses(60000);
        $this->post(route('admin.pencairan.tolak', $p), ['alasan' => 'Rekening tutup'])->assertSessionHas('error');
        $this->post(route('admin.pencairan.tolak', $p), ['alasan' => 'Rekening tutup', 'belum_transfer' => '0'])->assertSessionHas('error');
        $this->assertSame('diproses', $p->fresh()->status);
        $this->post(route('admin.pencairan.tolak', $p), ['alasan' => 'Rekening tutup', 'belum_transfer' => '1'])->assertSessionHas('success');
        $this->assertSame('ditolak', $p->fresh()->status);
    }

    #[DataProvider('transferSalah')]
    public function test_isian_transfer_diperiksa(string $kolom, array $ubah): void
    {
        $this->pesanan(100000);
        $p = $this->diproses(60000);
        $this->catat($p, $ubah)->assertSessionHasErrors($kolom);
        $this->assertSame('diproses', $p->fresh()->status);
    }

    public static function transferSalah(): array
    {
        return [
            'tanggal kosong' => ['tanggal_transfer', ['tanggal_transfer' => '']],
            'tanggal masa depan' => ['tanggal_transfer', ['tanggal_transfer' => '2026-12-24']],
            'tanggal sebelum pengajuan' => ['tanggal_transfer', ['tanggal_transfer' => '2026-12-22']],
            'tanggal tidak sah' => ['tanggal_transfer', ['tanggal_transfer' => 'kemarin']],
            'referensi kosong' => ['nomor_referensi', ['nomor_referensi' => '']],
        ];
    }

    public function test_berkas_bukti_diperiksa(): void
    {
        $this->pesanan(100000);
        $p = $this->diproses(60000);
        $palsu = tempnam(sys_get_temp_dir(), 'uji'); // berkas sungguhan, karena fake() menebak jenis dari namanya
        file_put_contents($palsu, '<?php echo 1;');
        foreach ([new UploadedFile($palsu, 'x.pdf', 'application/pdf', null, true), UploadedFile::fake()->create('x.exe', 10), UploadedFile::fake()->create('x.pdf', 2049, 'application/pdf')] as $berkas) {
            $this->catat($p, ['bukti_transfer' => $berkas])->assertSessionHasErrors('bukti_transfer');
        }
        unlink($palsu);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_bukti_terenkripsi_dan_hanya_dibuka_admin_dan_pemilik(): void
    {
        $this->pesanan(100000);
        $p = $this->diproses(60000);
        $this->catat($p, ['bukti_transfer' => $this->bukti()]);
        $path = $p->fresh()->bukti_transfer;
        $this->assertStringStartsWith('bukti-transfer/', $path);
        $this->assertStringStartsWith(BerkasPrivat::TANDA, Storage::disk('local')->get($path));

        $this->assertSame(self::PDF, $this->get(route('admin.pencairan.bukti', $p))->assertOk()->getContent());
        $this->actingAs($this->penjual);
        $this->assertSame(self::PDF, $this->get(route('portal.pencairan.bukti', $p))->assertOk()->getContent());
        $this->get(route('portal.pencairan.index'))->assertSee(route('portal.pencairan.bukti', $p));
        $this->get(route('admin.pencairan.bukti', $p))->assertForbidden();
        $this->actingAs($this->buatAlumni()->user)->get(route('portal.pencairan.bukti', $p))->assertForbidden();
        $this->actingAs($this->pembeli)->get(route('portal.pencairan.bukti', $p))->assertForbidden();
        auth()->logout();
        $this->get(route('portal.pencairan.bukti', $p))->assertRedirect(route('login'));
    }

    public function test_bukti_yang_tidak_ada_404(): void
    {
        $this->pesanan(100000);
        $p = $this->diproses(60000);
        $this->get(route('admin.pencairan.bukti', $p))->assertNotFound();
    }

    public function test_perintah_enkripsi_mencakup_bukti_transfer(): void
    {
        Storage::disk('local')->put('bukti-transfer/lama.pdf', self::PDF);
        $this->artisan('berkas:enkripsi')->expectsOutput('Dienkripsi: 1')->assertExitCode(0);
        $this->assertSame(self::PDF, BerkasPrivat::buka('bukti-transfer/lama.pdf'));
    }

    public function test_bukti_dihapus_jika_pencatatan_gagal(): void
    {
        $o = $this->pesanan(100000);
        $diajukan = $this->ajukan(60000);
        $this->catat($diajukan, ['bukti_transfer' => $this->bukti()])->assertSessionHas('error');
        $this->assertSame([], Storage::disk('local')->allFiles());

        AlurPencairan::proses($diajukan, $this->admin);
        $o->payment->update(['transaction_status' => 'refund']); // perlu konfirmasi
        $this->catat($diajukan, ['bukti_transfer' => $this->bukti()])->assertSessionHas('error');
        $this->assertSame([], Storage::disk('local')->allFiles());

        PencairanDana::updating(fn () => throw new RuntimeException('Database putus'));
        $this->catat($diajukan, ['bukti_transfer' => $this->bukti(), 'konfirmasi' => '1'])->assertServerError();
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame('diproses', $diajukan->fresh()->status);
    }

    public function test_peringatan_setelah_diproses_meminta_konfirmasi_tanpa_memblokir(): void
    {
        $o = $this->pesanan(100000);
        $p = $this->diproses(100000);
        $this->tab('diproses')->assertDontSee('name="konfirmasi"', false);
        $o->payment->update(['transaction_status' => 'refund']);
        $this->usaha->update(['status_verifikasi' => 'suspended']);

        $this->tab('diproses')->assertSee('Saldo usaha kurang Rp 100.000')->assertSee('sedang disuspend')->assertSee('name="konfirmasi"', false);
        $this->catat($p)->assertSessionHas('error');
        $this->catat($p, ['konfirmasi' => '1'])->assertSessionHas('success');
        $this->assertSame('ditransfer', $p->fresh()->status);
    }

    public function test_usaha_disuspend_tidak_bisa_diproses_tetapi_bisa_ditolak(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(60000);
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $this->tab('diajukan')->assertSee('sedang disuspend')->assertDontSee('Tandai Diproses');
        $this->post(route('admin.pencairan.proses', $p))->assertSessionHas('error');
        $this->post(route('admin.pencairan.tolak', $p), ['alasan' => 'Usaha disuspend'])->assertSessionHas('success');
    }

    public function test_rekening_yang_tidak_terbaca_tidak_merusak_halaman(): void
    {
        $this->pesanan(200000);
        $p = $this->ajukan(60000);
        $this->rusakkanRekening($p);
        $this->tab('diajukan')->assertOk()->assertSee('Nomor rekening tidak bisa dibaca')->assertDontSee('Tandai Diproses');
        $this->post(route('admin.pencairan.proses', $p))->assertSessionHas('error');
        $this->post(route('admin.pencairan.tolak', $p), ['alasan' => 'Isi ulang rekening'])->assertSessionHas('success');
        $this->tab('riwayat')->assertOk()->assertSee('Nomor rekening tidak bisa dibaca');
    }

    public function test_ringkasan_semua_usaha_dan_pesanan_tanpa_tanggal(): void
    {
        $this->pesanan(100000);
        $this->pesanan(25000, ['selesai_at' => null]);
        $this->pesanan(33000, ['status_pesanan' => 'dikirim']);
        $this->ajukan(60000);
        $lain = $this->buatUsaha($this->buatAlumni());
        $produk = $this->buatProduk($lain);
        $this->pesanan(500000, [], 'settlement', $produk);

        // Tersedia 40.000 + 500.000, sedang diajukan 60.000.
        $this->tab('diajukan')->assertSeeInOrder(['Belum dicairkan', 'Rp 600.000', 'Tersedia', 'Rp 540.000', 'Dalam pengajuan', 'Rp 60.000', 'Tertahan', 'Rp 33.000'])
            ->assertSee('1 pesanan selesai tanpa tanggal selesai')->assertSee('Rp 25.000');
    }

    public function test_saldo_negatif_dilaporkan_terpisah(): void
    {
        $o = $this->pesanan(100000);
        $this->transfer($this->diproses(100000));
        $o->payment->update(['transaction_status' => 'chargeback']);
        $lain = $this->buatProduk($this->buatUsaha($this->buatAlumni()));
        $this->pesanan(70000, [], 'settlement', $lain);
        $this->tab('riwayat')->assertSeeInOrder(['Belum dicairkan', 'Rp 70.000'])->assertSee('1 usaha bersaldo negatif')->assertSee('-Rp 100.000');
    }

    public function test_jumlah_kueri_daftar_tidak_bertambah_dengan_jumlah_usaha(): void
    {
        $hitung = function (string $tab): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->tab($tab)->assertOk();

            return count(DB::getQueryLog());
        };
        $buat = function (int $n, bool $proses): void {
            for ($i = 0; $i < $n; $i++) {
                /** @var Business $u */
                $u = $this->buatUsaha($this->buatAlumni());
                $this->pesanan(100000, [], 'settlement', $this->buatProduk($u));
                $p = $this->ajukan(60000, [], $u->alumniProfile->user, $u);
                $proses && AlurPencairan::proses($p, $this->admin);
            }
        };
        foreach (['diajukan' => false, 'diproses' => true] as $tab => $proses) {
            $buat(2, $proses);
            $hitung($tab); // permintaan pertama ikut memuat relasi akun admin
            $dua = $hitung($tab);
            $buat(6, $proses);
            $this->assertSame($dua, $hitung($tab), $tab);
        }
    }

    public function test_menu_menampilkan_jumlah_pencairan_yang_menunggu(): void
    {
        $this->pesanan(100000);
        $this->ajukan(60000);
        $this->assertSame(['diajukan' => 1, 'diproses' => 0], $this->tab('diajukan')->viewData('hitung'));
        $this->get(route('admin.dashboard'))->assertSee('data-badge="admin.pencairan.*:1"', false);
    }

    public function test_semua_rute_admin_tertutup_untuk_selain_admin(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(60000);
        foreach ([$this->penjual, $this->pembeli, null] as $user) {
            auth()->logout();
            $user && $this->actingAs($user);
            $status = $user ? 403 : 302;
            $this->tab('diajukan')->assertStatus($status);
            $this->get(route('admin.pencairan.bukti', $p))->assertStatus($status);
            foreach (['proses', 'tolak', 'transfer'] as $aksi) {
                $this->post(route("admin.pencairan.{$aksi}", $p), ['alasan' => 'Alasan uji'])->assertStatus($status);
            }
        }
        $this->assertSame('diajukan', $p->fresh()->status);
    }
}
