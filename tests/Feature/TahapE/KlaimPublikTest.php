<?php

namespace Tests\Feature\TahapE;

use App\Support\Statistik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\BuatData;
use Tests\TestCase;

/** Halaman publik hanya boleh memuat klaim yang terbukti dari kode atau database. */
class KlaimPublikTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const KLAIM_LAMA = [
        'rekening bersama', 'proteksi transaksi', 'validasi nim otomatis', 'sim-dak', 'sinkronisasi', 'sinkron pangkalan',
        'pangkalan data', 'database nim', 'database kelulusan', 'verifikasi instan', 'aktif seketika', 'end-to-end', '256-bit',
        'tls 1.3', 'terenkripsi dak', 'enkripsi berlapis', 'rp 14,2', "'14,2'", '98,4', 'usaha favorit', 'tender',
        'kerja sama korporasi', 'subkontrak', 'puluhan ribu', 'ribuan', 'bebas bot', 'respon tiket', '1x24', '1×24',
        'mancanegara', 'jangkauan global', 'berdaya saing global', 'testimoni', 'stat_mode', '884201', 'alumnimap@amikom',
        'khusus alumni',
    ];

    public function test_klaim_lama_tidak_ada_di_kode_tampilan(): void
    {
        $berkas = collect([resource_path('views'), resource_path('js'), app_path(), config_path(), lang_path()])
            ->flatMap(fn ($folder) => File::allFiles($folder))->map->getPathname()->push(base_path('.env.example'));

        $temuan = [];
        foreach ($berkas as $path) {
            $isi = mb_strtolower(File::get($path));
            foreach (self::KLAIM_LAMA as $klaim) {
                if (str_contains($isi, $klaim)) {
                    $temuan[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path).": {$klaim}";
                }
            }
        }

        $this->assertSame([], $temuan);
    }

    public function test_klaim_lama_tidak_tampil_di_halaman_publik(): void
    {
        $usaha = $this->buatUsaha($this->buatAlumni(), 'approved');

        foreach ([route('home'), route('login'), route('register.alumni'), route('register.masyarakat'), route('peta'), route('direktori'), $usaha->url()] as $url) {
            $teks = mb_strtolower($this->get($url)->assertOk()->getContent());
            foreach (self::KLAIM_LAMA as $klaim) {
                $this->assertStringNotContainsString($klaim, $teks, $url);
            }
        }
    }

    public function test_pengganti_klaim_tampil(): void
    {
        $this->get(route('home'))->assertSee('Pembayaran diproses lewat Midtrans.')
            ->assertSee('Ijazah atau SKL diperiksa manual oleh admin DAK.')
            ->assertSee('Segera hadir: ruang diskusi alumni.');
        $this->get(route('login'))->assertSee('Pembayaran diproses lewat Midtrans.')
            ->assertSee('Ijazah atau SKL diperiksa manual oleh admin DAK.');
        $this->get(route('register.alumni'))->assertSee('Admin DAK akan memeriksa berkas Anda.');
        $this->get(route('forum'))->assertRedirect(route('home'))->assertSessionHas('info', 'Forum B2B segera hadir.');
    }

    public function test_statistik_hanya_menghitung_yang_tampil_untuk_publik(): void
    {
        $pemilik = $this->buatAlumni();
        $jogja = ['provinsi' => 'DI Yogyakarta'];
        $a = $this->buatUsaha($pemilik, 'approved', $jogja);
        $b = $this->buatUsaha($pemilik, 'approved', ['provinsi' => 'Bali', 'category_id' => $a->category_id]);
        $this->buatProduk($a);
        $this->buatProduk($a, ['is_active' => false]);
        $this->buatProduk($b)->delete();

        // Tidak tampil untuk publik: menunggu, disuspend, dan dihapus.
        foreach (['pending', 'suspended'] as $status) {
            $this->buatProduk($this->buatUsaha($pemilik, $status, ['provinsi' => 'Aceh']));
        }
        $terhapus = $this->buatUsaha($pemilik, 'approved', ['provinsi' => 'Papua']);
        $this->buatProduk($terhapus);
        $terhapus->delete();

        $this->assertSame(['usaha' => 2, 'provinsi' => 2, 'klaster' => 1, 'produk' => 1], Statistik::ringkas());

        $this->get(route('home'))->assertSeeTextInOrder(['2', 'Usaha Terverifikasi', '2', 'Provinsi di Indonesia', '1', 'Klaster Usaha', '1', 'Produk Aktif']);
    }

    public function test_angka_statistik_tidak_dibulatkan_ke_atas(): void
    {
        $this->assertSame('10', Statistik::format(10));
        $this->assertSame('1.850', Statistik::format(1850));
    }

    public function test_tag_pencarian_berasal_dari_usaha_publik(): void
    {
        $pemilik = $this->buatAlumni();
        $this->buatUsaha($pemilik, 'approved', ['tags' => ['Kopi Susu']]);
        $this->buatUsaha($pemilik, 'pending', ['tags' => ['Rahasia']]);

        $this->get(route('home'))->assertSee('Kopi Susu')->assertDontSee('Rahasia')->assertDontSee('#SoftwareHouse');
    }
}
