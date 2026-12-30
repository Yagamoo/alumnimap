<?php

namespace Tests\Feature\TahapL;

use App\Models\BusinessReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

/** Perbaikan kecil dari pemeriksaan setiap halaman di L4 (SRS 3.1 dan 5.1.1). */
class PemeriksaanTampilanTest extends TestCase
{
    use BuatData, RefreshDatabase;

    /** Isian yang terlihat harus punya nama untuk pembaca layar. */
    private function tanpaNama(string $html): array
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8">'.$html);
        $x = new \DOMXPath($dom);
        $buruk = [];
        foreach ($x->query('//input[not(@type="hidden") and not(@tabindex="-1")] | //select | //textarea') as $e) {
            $punya = $e->getAttribute('aria-label') || $e->getAttribute(':aria-label')
                || $x->query('ancestor::label', $e)->length
                || ($e->getAttribute('id') && $x->query('//label[@for="'.$e->getAttribute('id').'"]')->length);
            $punya || $buruk[] = $dom->saveHTML($e);
        }

        return $buruk;
    }

    public function test_semua_isian_punya_nama(): void
    {
        $pemilik = $this->buatAlumni();
        $usaha = $this->buatUsaha($pemilik);
        $produk = $this->buatProduk($usaha);
        $this->buatUsaha($this->buatAlumni('pending'), 'pending');
        $ditolak = $this->buatAlumni('rejected');
        BusinessReport::create(['business_id' => $usaha->id, 'user_id' => $this->buatMasyarakat()->id, 'alasan_laporan' => 'penipuan', 'status_laporan' => 'pending']);
        $temuan = [];
        $periksa = function (array $alamat) use (&$temuan) {
            foreach ($alamat as $a) {
                if ($b = $this->tanpaNama($this->get($a)->assertOk()->getContent())) {
                    $temuan[$a] = $b;
                }
            }
        };

        $periksa(['/', '/beranda', '/direktori', '/masuk', '/daftar/alumni', '/daftar/masyarakat', '/lupa-kata-sandi', $usaha->url(), $produk->url()]);
        $this->actingAs($this->buatMasyarakat());
        $periksa([$usaha->url(), $produk->url(), '/forum']);
        $this->actingAs($pemilik->user);
        $periksa(['/portal/usaha', '/portal/usaha/tambah', "/portal/usaha/{$usaha->id}/ubah", "/portal/usaha/{$usaha->id}/produk/tambah", "/portal/usaha/{$usaha->id}/voucher/tambah", '/portal/pencairan', '/portal/statistik', '/forum/tulis']);
        $this->actingAs($ditolak->user);
        $periksa(['/portal/verifikasi-ulang']);
        $this->actingAs($this->buatAdmin());
        $periksa(['/admin/alumni', '/admin/usaha', '/admin/data', '/admin/audit', '/admin/laporan', '/admin/pencairan', '/admin/pesanan', "/admin/data/usaha/{$usaha->id}/ubah", "/admin/data/akun/{$pemilik->user_id}/ubah"]);

        $this->assertSame([], $temuan);
    }

    public function test_pin_pratinjau_di_beranda_tidak_menumpuk(): void
    {
        $k = config('amikom.kampus');
        foreach ([[0, 0], [0.003, 0.003], [0.01, 0.03], [0.011, 0.031], [-0.005, -0.03], [-0.04, -0.03], [0.012, -0.035]] as [$lat, $lng]) {
            $this->buatUsaha($this->buatAlumni(), 'approved', ['latitude' => $k['lat'] + $lat, 'longitude' => $k['lng'] + $lng]);
        }
        $pin = $this->get('/beranda')->assertOk()->viewData('pin');
        $this->assertNotEmpty($pin);
        foreach ($pin as $i => $a) {
            $this->assertTrue(abs($a['x'] - 50) >= 18 || abs($a['y'] - 48) >= 20); // penanda kampus
            foreach (array_slice($pin, $i + 1) as $b) {
                $this->assertTrue(abs($a['x'] - $b['x']) >= 21 || abs($a['y'] - $b['y']) >= 20);
            }
        }
        $this->assertTrue(collect($pin)->every(fn ($p) => $p['y'] <= 62)); // tidak di balik kartu usaha
    }

    public function test_foto_di_kartu_peta_tidak_menutupi_nama_usaha(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\.kartu-foto \{[^}]*height: 104px;[^}]*overflow: hidden;/', $css);
    }

    public function test_tombol_filter_forum_dan_keranjang_rapi_di_layar_kecil(): void
    {
        $produk = $this->buatProduk($this->buatUsaha($this->buatAlumni()));
        $this->actingAs($this->buatMasyarakat());

        $this->get('/forum')->assertOk()->assertSee('class="w-full rounded-full bg-purple-900 px-6 py-2.5 text-sm font-semibold text-white sm:w-auto">Cari', false);
        $html = $this->get($produk->url())->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#Jumlah</label>\s*<div class="flex flex-wrap items-start gap-3">#', $html);
    }

    public function test_isian_pencarian_beranda_punya_penanda_fokus(): void
    {
        $this->assertSame(3, substr_count($this->get('/beranda')->assertOk()->getContent(), 'focus-within:ring-2 focus-within:ring-purple-700'));
    }

    public function test_lokasi_anda_dan_radius_tampil_di_peta(): void
    {
        $js = file_get_contents(resource_path('js/peta.js'));
        $this->assertStringContainsString('<span class="lokasi-nama">Lokasi Anda</span>', $js);
        $this->assertStringContainsString('fitBounds(this._radiusLingkar.getBounds()', $js);
    }
}
