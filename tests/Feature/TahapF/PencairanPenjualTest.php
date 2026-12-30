<?php

namespace Tests\Feature\TahapF;

use App\Models\PencairanDana;
use App\Support\AlurPencairan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PencairanPenjualTest extends TestCase
{
    use DataPencairan, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPencairan();
        $this->actingAs($this->penjual);
    }

    private function kirim(array $ubah = []): TestResponse
    {
        return $this->from($this->halaman())->post(route('portal.pencairan.store', $this->usaha), [
            'jumlah' => '60000', 'nama_bank' => 'BCA', 'nomor_rekening' => self::REKENING, 'nama_pemilik' => 'Nama Karangan', 'password' => 'password', ...$ubah,
        ]);
    }

    private function halaman(): string
    {
        return route('portal.pencairan.index', ['usaha' => $this->usaha->id]);
    }

    public function test_halaman_menampilkan_saldo_tertahan_beserta_alasan_total_dan_riwayat(): void
    {
        $this->pesanan(500000);
        $this->pesanan(70000, ['status_pesanan' => 'dikirim']);
        $this->pesanan(80000, ['selesai_at' => now()]);
        $this->pesanan(90000, [], 'chargeback');
        $this->pesanan(11000)->masalah()->create(['jenis' => 'perlu_admin', 'alasan' => 'Uji']);
        $this->transfer($this->diproses(150000));

        $this->get($this->halaman())->assertOk()->assertSeeInOrder(['Saldo tersedia', 'Rp 350.000', 'Saldo tertahan', 'Rp 251.000', 'Sudah ditransfer', 'Rp 150.000'])
            ->assertSee('Pesanan belum selesai')->assertSee('Rp 70.000')->assertSee('Masih dalam masa tunggu')->assertSee('Rp 80.000')
            ->assertSee('Sedang ditinjau admin')->assertSee('Rp 11.000')->assertSee('Dana ditarik bank')->assertSee('Rp 90.000')
            ->assertSee('REF-1')->assertSee('•••• 5432')->assertDontSee(self::REKENING);
    }

    public function test_pengajuan_tersimpan_dan_formulir_diganti_status(): void
    {
        $this->pesanan(100000);
        $this->get($this->halaman())->assertSee('Tarik Semua')->assertSee('100.000');
        $this->kirim()->assertRedirect($this->halaman())->assertSessionHas('success');

        $p = PencairanDana::sole();
        $this->assertSame(['diajukan', 60000, 'BCA', self::REKENING, 'Nama Karangan'], [$p->status, (int) $p->jumlah, $p->nama_bank, $p->nomor_rekening, $p->nama_pemilik]);
        $this->get($this->halaman())->assertDontSee('Tarik Semua')->assertSee('Batalkan Pengajuan');
    }

    public function test_bank_lainnya_memakai_nama_yang_diketik(): void
    {
        $this->pesanan(100000);
        $this->kirim(['nama_bank' => 'Lainnya'])->assertSessionHasErrors('bank_lain');
        $this->kirim(['nama_bank' => 'Lainnya', 'bank_lain' => 'Bank Daerah Uji'])->assertSessionHas('success');
        $this->assertSame('Bank Daerah Uji', PencairanDana::sole()->nama_bank);
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_ditolak(string $kolom, array $ubah): void
    {
        $this->pesanan(100000);
        $this->kirim($ubah)->assertRedirect($this->halaman())->assertSessionHasErrors($kolom);
        $this->assertDatabaseCount('pencairan_dana', 0);
    }

    public static function isianSalah(): array
    {
        return [
            'jumlah kosong' => ['jumlah', ['jumlah' => '']],
            'jumlah pecahan' => ['jumlah', ['jumlah' => '50000.5']],
            'jumlah nol' => ['jumlah', ['jumlah' => '0']],
            'bank tidak dikenal' => ['nama_bank', ['nama_bank' => 'Bank Asal']],
            'rekening berhuruf' => ['nomor_rekening', ['nomor_rekening' => '12345abc']],
            'rekening berspasi' => ['nomor_rekening', ['nomor_rekening' => '1234 5678']],
            'rekening terlalu pendek' => ['nomor_rekening', ['nomor_rekening' => '1234']],
            'rekening array' => ['nomor_rekening', ['nomor_rekening' => ['1']]],
            'nama pemilik berisi angka' => ['nama_pemilik', ['nama_pemilik' => self::REKENING]],
            'nama pemilik kosong' => ['nama_pemilik', ['nama_pemilik' => '']],
            'kata sandi kosong' => ['password', ['password' => '']],
        ];
    }

    public function test_penolakan_aturan_saldo_tampil_dan_rahasia_tidak_masuk_sesi(): void
    {
        $this->pesanan(100000);
        $this->kirim(['jumlah' => '100001'])->assertSessionHas('error');
        $this->assertStringContainsString('melebihi saldo', session('error'));
        $this->assertSame('100001', session()->getOldInput('jumlah'));
        $this->kirim(['nama_pemilik' => ''])->assertSessionHasErrors('nama_pemilik');
        $this->assertNull(session()->getOldInput('nomor_rekening'));
        $this->assertNull(session()->getOldInput('password'));
        $this->assertStringNotContainsString(self::REKENING, serialize(session()->all()));
    }

    public function test_kata_sandi_salah_ditolak_dan_dikunci_setelah_lima_kali(): void
    {
        $this->pesanan(100000);
        for ($i = 0; $i < 5; $i++) {
            $this->kirim(['password' => 'salah'])->assertSessionHasErrors(['password' => 'Kata sandi tidak sesuai.']);
        }
        $this->kirim()->assertSessionHasErrors('password');
        $this->assertStringContainsString('Coba lagi dalam 15 menit', session('errors')->first('password'));
        $this->assertDatabaseCount('pencairan_dana', 0);

        $this->travel(16)->minutes();
        $this->kirim()->assertSessionHas('success');
    }

    public function test_kata_sandi_benar_menghapus_hitungan_gagal(): void
    {
        $this->pesanan(500000);
        for ($i = 0; $i < 4; $i++) {
            $this->kirim(['password' => 'salah']);
        }
        $this->kirim()->assertSessionHas('success');
        AlurPencairan::batalkan(PencairanDana::sole(), $this->penjual);
        for ($i = 0; $i < 4; $i++) {
            $this->kirim(['password' => 'salah']);
        }
        $this->kirim()->assertSessionHas('success');
    }

    public function test_rekening_terakhir_ditawarkan_tersamar_dan_disalin_di_server(): void
    {
        $this->pesanan(500000);
        $lama = $this->ajukan(50000);
        AlurPencairan::tolak($lama, $this->admin, 'Alasan uji');

        $this->get($this->halaman())->assertSee('Rekening terakhir')->assertSee('•••• 5432')->assertDontSee(self::REKENING);
        $this->kirim(['rekening_dari' => $lama->id, 'nama_bank' => null, 'nomor_rekening' => null, 'nama_pemilik' => null])->assertSessionHas('success');
        $baru = PencairanDana::latest('id')->first();
        $this->assertSame([self::REKENING, 'Bank Karangan', 'Nama Karangan'], [$baru->nomor_rekening, $baru->nama_bank, $baru->nama_pemilik]);
    }

    public function test_rekening_milik_usaha_lain_tidak_bisa_dipakai(): void
    {
        $lain = $this->buatUsaha($this->buatAlumni());
        $this->pesanan(100000, [], 'settlement', $this->buatProduk($lain));
        $punyaLain = $this->ajukan(50000, [], $lain->alumniProfile->user, $lain);
        $this->pesanan(100000);
        $this->kirim(['rekening_dari' => $punyaLain->id])->assertSessionHasErrors('rekening_dari');
        $this->assertDatabaseCount('pencairan_dana', 1);
    }

    public function test_rekening_yang_tidak_terbaca_tidak_merusak_halaman(): void
    {
        $this->pesanan(500000);
        $p = $this->ajukan(50000);
        $this->rusakkanRekening($p);
        $this->get($this->halaman())->assertOk()->assertSee('Nomor rekening tidak bisa dibaca');
        AlurPencairan::batalkan($p->fresh(), $this->penjual);
        $this->get($this->halaman())->assertOk()->assertDontSee('Rekening terakhir')->assertSee('Tarik Semua');
        $this->kirim(['rekening_dari' => $p->id])->assertSessionHasErrors('rekening_dari');
    }

    public function test_pembatalan_hanya_saat_diajukan(): void
    {
        $this->pesanan(500000);
        $p = $this->ajukan(50000);
        $this->post(route('portal.pencairan.batalkan', $p))->assertSessionHas('success');
        $this->assertSame('dibatalkan', $p->fresh()->status);

        $q = $this->diproses(50000);
        $this->get($this->halaman())->assertDontSee('Batalkan Pengajuan');
        $this->post(route('portal.pencairan.batalkan', $q))->assertSessionHas('error');
        $this->assertSame('diproses', $q->fresh()->status);
    }

    public function test_usaha_orang_lain_ditolak_403(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(50000);
        $this->actingAs($this->buatAlumni()->user);
        $this->get($this->halaman())->assertForbidden();
        $this->kirim()->assertForbidden();
        $this->post(route('portal.pencairan.batalkan', $p))->assertForbidden();
        $this->assertSame('diajukan', $p->fresh()->status);
    }

    public function test_saldo_kosong_negatif_dan_disuspend_tidak_menampilkan_formulir(): void
    {
        $this->get($this->halaman())->assertOk()->assertSee('Belum ada saldo yang bisa dicairkan')->assertDontSee('Tarik Semua');

        $o = $this->pesanan(100000);
        $this->transfer($this->diproses(100000));
        $o->payment->update(['transaction_status' => 'chargeback']);
        $this->get($this->halaman())->assertSee('-Rp 100.000')->assertSee('Saldo usaha sedang negatif')->assertDontSee('Tarik Semua');

        $this->pesanan(300000);
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $this->get($this->halaman())->assertSee('sedang disuspend')->assertDontSee('Tarik Semua');
        $this->kirim()->assertSessionHas('error');
        $this->assertDatabaseCount('pencairan_dana', 1);
    }

    public function test_alumni_tanpa_usaha_tetap_bisa_membuka_halaman(): void
    {
        $this->actingAs($this->buatAlumni()->user)->get(route('portal.pencairan.index'))->assertOk()->assertSee('Belum ada usaha');
    }
}
