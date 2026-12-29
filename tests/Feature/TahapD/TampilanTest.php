<?php

namespace Tests\Feature\TahapD;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

class TampilanTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private function admin(): User
    {
        return User::create(['email' => 'admin@example.test', 'password' => 'x', 'role' => 'admin', 'status_akun' => 'active', 'status_verifikasi' => 'approved']);
    }

    /** Tanpa grid-cols-1, kolom grid melebar mengikuti isinya dan halaman bergeser ke samping di HP. */
    public function test_kolom_form_usaha_dan_verifikasi_tidak_melebihi_layar_hp(): void
    {
        $this->actingAs($this->buatAlumni()->user)->get(route('portal.usaha.create'))->assertOk()
            ->assertSee('class="grid grid-cols-1 gap-6 lg:grid-cols-3"', false);

        $this->actingAs($this->admin());
        foreach (['admin.alumni.index', 'admin.usaha.index'] as $rute) {
            $this->get(route($rute))->assertOk()->assertSee('class="grid grid-cols-1 gap-6 lg:grid-cols-5"', false);
        }
    }

    public function test_pendaftaran_alumni_tidak_menjanjikan_email(): void
    {
        $this->get(route('register.alumni'))->assertOk()
            ->assertSee('Notifikasi status akan dikirim via WhatsApp.')->assertDontSee('Email terdaftar');
    }

    public function test_label_halaman_publik_berbahasa_indonesia(): void
    {
        $usaha = $this->buatUsaha($this->buatAlumni(), 'approved');
        $rute = [route('beranda'), route('login'), route('register.alumni'), route('register.masyarakat'), $usaha->url()];

        foreach ($rute as $url) {
            $isi = $this->get($url)->assertOk();
            foreach (['Verified', 'Validated', 'Ecosystem', 'Gateway', 'Realtime', 'Preview', 'Ganti File'] as $kata) {
                $isi->assertDontSee($kata);
            }
        }
    }

    public function test_penomoran_halaman_berbahasa_indonesia(): void
    {
        $pemilik = $this->buatAlumni();
        for ($i = 0; $i < 60; $i++) {
            $this->buatUsaha($pemilik, 'approved');
        }

        $this->get(route('direktori'))->assertOk()
            ->assertSeeTextInOrder(['Menampilkan', 'sampai', 'dari', '60', 'data'])
            ->assertSee('Berikutnya')->assertDontSee('Showing')->assertDontSee('results')->assertDontSee('Next');
    }

    #[DataProvider('kodeGalat')]
    public function test_halaman_galat_berbahasa_indonesia(int $kode, string $teks): void
    {
        config(['app.debug' => false]);
        Route::get('/uji-galat', fn () => abort($kode));

        $this->get('/uji-galat')->assertStatus($kode)->assertSeeText($teks);
    }

    public static function kodeGalat(): array
    {
        return [
            [403, 'Akses ditolak'], [404, 'Halaman tidak ditemukan'], [419, 'Sesi habis. Muat ulang halaman, lalu coba lagi'],
            [429, 'Terlalu banyak permintaan. Coba lagi sebentar lagi'], [500, 'Terjadi gangguan di server'], [503, 'Layanan sedang tidak tersedia'],
        ];
    }

    public function test_pesan_validasi_bawaan_berbahasa_indonesia(): void
    {
        $usaha = $this->buatUsaha($this->buatAlumni(), 'approved');

        $this->actingAs($this->buatAlumni()->user)
            ->post(route('usaha.laporan', $usaha), ['alasan_laporan' => 'tidak-ada', 'deskripsi_laporan' => str_repeat('a', 1001)])
            ->assertSessionHasErrors([
                'alasan_laporan' => 'Alasan laporan tidak valid.',
                'deskripsi_laporan' => 'Deskripsi laporan maksimal 1000 karakter.',
            ]);
    }
}
