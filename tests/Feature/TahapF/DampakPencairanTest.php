<?php

namespace Tests\Feature\TahapF;

use App\Models\AuditLog;
use App\Models\Notifikasi;
use App\Models\PencairanDana;
use App\Models\User;
use App\Support\AlurPencairan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DampakPencairanTest extends TestCase
{
    use DataPencairan, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPencairan();
    }

    /** Coba hapus lewat ketiga jalan: pemilik, admin (usaha), dan admin (akun). */
    private function assertHapus(bool $boleh, string $pesan = ''): void
    {
        $jalan = [
            [$this->penjual, fn () => $this->delete(route('portal.usaha.destroy', $this->usaha))],
            [$this->admin, fn () => $this->delete(route('admin.data.usaha.hapus', $this->usaha), ['alasan' => 'Alasan uji'])],
            [$this->admin, fn () => $this->delete(route('admin.data.akun.hapus', $this->penjual), ['alasan' => 'Alasan uji'])],
        ];
        foreach ($jalan as [$oleh, $hapus]) {
            $this->actingAs($oleh);
            $hapus()->assertSessionHas($boleh ? 'success' : 'error');
            if (! $boleh) {
                $this->assertStringContainsString($pesan, session('error'));
                $this->assertNotSoftDeleted($this->usaha);
                $this->assertNotSoftDeleted($this->penjual);
            }
            $this->usaha->fresh()->restore(); // supaya jalan berikutnya diuji dari keadaan yang sama
        }
        $boleh && $this->assertSoftDeleted($this->penjual);
    }

    public function test_saldo_tersedia_menghalangi_penghapusan(): void
    {
        $this->pesanan(100000);
        $this->assertHapus(false, 'saldo tersedia Rp 100.000');
    }

    public function test_saldo_negatif_menghalangi_penghapusan(): void
    {
        $o = $this->pesanan(100000);
        $this->transfer($this->diproses(100000));
        $o->payment->update(['transaction_status' => 'chargeback']);
        $this->assertHapus(false, 'saldo negatif -Rp 100.000');
    }

    public function test_masa_tunggu_menghalangi_penghapusan(): void
    {
        $this->pesanan(100000, ['selesai_at' => now()]);
        $this->assertHapus(false, 'dana tertahan Rp 100.000');
    }

    public function test_dana_ditinjau_dan_belum_selesai_menghalangi_penghapusan(): void
    {
        $this->pesanan(40000)->masalah()->create(['jenis' => 'perlu_admin', 'alasan' => 'Uji']);
        $this->pesanan(60000, ['status_pesanan' => 'dikirim', 'selesai_at' => null]);
        $this->assertHapus(false, 'dana tertahan Rp 100.000');
    }

    public function test_pencairan_aktif_menghalangi_walau_saldo_nol(): void
    {
        $this->pesanan(100000);
        $this->ajukan(100000);
        $this->assertHapus(false, 'pencairan Rp 100.000 belum selesai');
    }

    public function test_dana_ditarik_bank_dan_tanpa_tanggal_tidak_menghalangi(): void
    {
        $this->pesanan(100000, [], 'chargeback');
        $this->pesanan(50000, ['selesai_at' => null]);
        $this->assertHapus(true);
    }

    public function test_setelah_semua_dana_ditransfer_boleh_dihapus_dan_riwayat_tetap_tampil(): void
    {
        $this->pesanan(100000);
        $this->transfer($this->diproses(100000));
        $this->assertHapus(true);
        $this->assertDatabaseCount('pencairan_dana', 1);
        $this->actingAs($this->admin)->get(route('admin.pencairan.index', ['tab' => 'riwayat']))->assertOk()->assertSee('Kopi Uji Coba');
    }

    public function test_pengajuan_usaha_disuspend_tersimpan_dan_bisa_diproses_setelah_aktif(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(100000);
        $this->actingAs($this->admin);
        $this->post(route('admin.data.usaha.suspend', $this->usaha), ['alasan' => 'Alasan uji']);
        $this->post(route('admin.pencairan.proses', $p))->assertSessionHas('error');
        $this->assertSame('diajukan', $p->fresh()->status);
        $this->post(route('admin.data.usaha.aktifkan', $this->usaha));
        $this->post(route('admin.pencairan.proses', $p))->assertSessionHas('success');
    }

    /** @return array<string, string[]> judul notifikasi per penerima */
    private function judul(User $u): array
    {
        return Notifikasi::where('user_id', $u->id)->orderBy('id')->pluck('judul')->all();
    }

    public function test_notifikasi_setiap_langkah_ke_penerima_yang_tepat(): void
    {
        $this->pesanan(500000);
        AlurPencairan::batalkan($this->ajukan(50000), $this->penjual);
        AlurPencairan::tolak($this->ajukan(50000), $this->admin, 'Nama rekening berbeda');
        $this->transfer($this->diproses(50000));

        $this->assertSame(['Pengajuan pencairan dana', 'Pengajuan pencairan dibatalkan', 'Pengajuan pencairan dana', 'Pengajuan pencairan dana'], $this->judul($this->admin));
        $this->assertSame(['Pencairan dana ditolak', 'Pencairan dana diproses', 'Dana sudah ditransfer'], $this->judul($this->penjual));
        $this->assertSame([], $this->judul($this->pembeli));
        foreach ([[$this->admin, 4], [$this->penjual, 3]] as [$user, $jumlah]) {
            $tautan = Notifikasi::where('user_id', $user->id)->pluck('tautan');
            $this->assertCount($jumlah, $tautan);
            $tautan->each(fn ($t) => $this->actingAs($user)->get($t)->assertOk());
        }
    }

    public function test_kegagalan_notifikasi_tidak_membatalkan_proses(): void
    {
        $this->pesanan(100000);
        Schema::drop('notifikasi');
        $this->transfer($p = $this->diproses(100000));
        $this->assertSame('ditransfer', $p->fresh()->status);
    }

    public function test_kegagalan_whatsapp_tidak_membatalkan_proses(): void
    {
        config(['fonnte.token' => 'uji']);
        Http::fake(['*' => Http::response('rusak', 500)]);
        $this->pesanan(100000);
        $p = $this->diproses(100000);
        $this->app->terminate();
        $this->assertCount(1, Http::recorded()); // admin tidak punya nomor, jadi hanya penjual
        $this->assertSame('diproses', $p->fresh()->status);
    }

    public function test_audit_log_mencatat_semua_tindakan_dan_pelakunya(): void
    {
        $this->pesanan(500000);
        $isian = ['jumlah' => '50000', 'nama_bank' => 'BCA', 'nomor_rekening' => self::REKENING, 'nama_pemilik' => 'Nama Karangan', 'password' => 'password'];
        $aju = fn () => $this->actingAs($this->penjual)->post(route('portal.pencairan.store', $this->usaha), $isian);
        $terakhir = fn () => $this->usaha->hasMany(PencairanDana::class, 'business_id')->latest('id')->first();

        $aju();
        $this->post(route('portal.pencairan.batalkan', $terakhir()));
        $aju();
        $this->actingAs($this->admin)->post(route('admin.pencairan.tolak', $terakhir()), ['alasan' => 'Alasan uji']);
        $aju();
        $this->actingAs($this->admin)->post(route('admin.pencairan.proses', $terakhir()));
        $this->post(route('admin.pencairan.transfer', $terakhir()), ['tanggal_transfer' => '2026-12-23', 'nomor_referensi' => 'REF-1']);

        $j = $this->penjual->id;
        $a = $this->admin->id;
        $this->assertSame(
            [['pencairan.ajukan', $j], ['pencairan.batalkan', $j], ['pencairan.ajukan', $j], ['pencairan.tolak', $a], ['pencairan.ajukan', $j], ['pencairan.proses', $a], ['pencairan.transfer', $a]],
            AuditLog::orderBy('id')->get()->map(fn ($l) => [$l->aksi, $l->user_id])->all(),
        );
        $this->get(route('admin.audit.index'))->assertOk()->assertSee('Pencairan ditransfer')->assertSee('Rp 50.000');
    }

    #[DataProvider('caraMenulisRekening')]
    public function test_nomor_rekening_tidak_muncul_di_notifikasi_whatsapp_audit_atau_log(string $tulisan): void
    {
        config(['fonnte.token' => 'uji']);
        Http::fake(['*' => Http::response(['status' => true])]);
        $log = storage_path('logs/laravel.log');
        $awal = is_file($log) ? filesize($log) : 0;
        $this->pesanan(500000);

        AlurPencairan::tolak($this->ajukan(50000), $this->admin, "Rekening {$tulisan} tidak ditemukan, jumlah Rp 50.000 kembali");
        $this->transfer($this->diproses(50000), false, ['catatan_admin' => "Ke {$tulisan} lewat ATM"]);
        AlurPencairan::batalkan($this->ajukan(50000), $this->penjual);

        $this->app->terminate(); // WhatsApp dikirim setelah respons
        $kirim = Http::recorded()->map(fn ($r) => urldecode($r[0]->body()))->implode("\n");
        $this->assertStringContainsString('ditolak', $kirim);
        $this->assertStringContainsString('jumlah Rp 50.000 kembali', $kirim);
        $riwayat = '';
        foreach ([[$this->admin, 'admin', ['tab' => 'riwayat']], [$this->penjual, 'portal', ['usaha' => $this->usaha->id]]] as [$user, $peran, $q]) {
            $riwayat .= $this->actingAs($user)->get(route("{$peran}.pencairan.index", $q))->assertSee('[nomor disamarkan]')->getContent();
        }
        $semua = $riwayat.DB::table('pencairan_dana')->get()->toJson().$kirim.Notifikasi::all()->toJson().AuditLog::all()->toJson().(is_file($log) ? file_get_contents($log, offset: $awal) : '');
        $angka = preg_replace('/[\s.\-]+/', '', $semua);
        $this->assertStringNotContainsString('98765432', $angka);
    }

    #[DataProvider('caraMenulisRekening')]
    public function test_nomor_rekening_tidak_boleh_menjadi_nomor_referensi(string $tulisan): void
    {
        $this->pesanan(100000);
        $p = $this->diproses(50000);
        $this->actingAs($this->admin)->post(route('admin.pencairan.transfer', $p), ['tanggal_transfer' => '2026-12-23', 'nomor_referensi' => $tulisan])->assertSessionHas('error');
        $this->assertStringContainsString('bukan nomor rekening', session('error'));
        $this->assertSame('diproses', $p->fresh()->status);
    }

    public static function caraMenulisRekening(): array
    {
        return ['apa adanya' => [self::REKENING], 'berspasi' => ['0098 7654 32'], 'bertanda hubung' => ['009-876-5432'], 'tanpa nol depan' => ['98765432']];
    }

    public function test_halaman_statis_menjelaskan_pencairan(): void
    {
        $this->get(route('syarat'))->assertSee('Pencairan dana')->assertSee('3 hari')->assertSee('Rp 50.000')->assertSee('secara manual');
        $this->get(route('privasi'))->assertSee('Nomor rekening dienkripsi (AES-256)')->assertSee('bukti transfer');
        $this->get(route('bantuan'))->assertSee('Mencairkan dana (penjual)')->assertSee('Tarik Semua')->assertSee('id="pencairan"', false);
    }
}
