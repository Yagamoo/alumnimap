<?php

namespace Tests\Feature\TahapE;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

class HalamanStatisTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const DRAF = 'Draf, menunggu persetujuan pengelola';

    public static function halaman(): array
    {
        return [
            'syarat' => ['syarat', 'Syarat & Ketentuan', true, ['24 jam', 'satu usaha', 'Ongkir', 'admin', 'manual', 'suspend']],
            'privasi' => ['privasi', 'Kebijakan Privasi', true, ['Berkas ijazah dienkripsi (AES-256) dan hanya bisa dibuka admin.', 'Kata sandi disimpan dalam bentuk hash.', 'NIB', 'Midtrans', 'Fonnte', 'Yang tampil untuk publik', 'sudah lunas']],
            'bantuan' => ['bantuan', 'Pusat Bantuan', false, ['Mendaftar akun', 'Menambah usaha', 'Membeli produk', 'Cek Status Pembayaran', 'Memproses pesanan', 'Membatalkan pesanan', 'Laporkan usaha ini']],
        ];
    }

    #[DataProvider('halaman')]
    public function test_halaman_bisa_dibuka_tanpa_login(string $rute, string $judul, bool $draf, array $isi): void
    {
        $r = $this->get(route($rute))->assertOk()->assertSee($judul);
        foreach ($isi as $teks) {
            $r->assertSee($teks);
        }
        $draf ? $r->assertSee(self::DRAF) : $r->assertDontSee(self::DRAF);
        $r->assertDontSee('jam kerja');
    }

    public function test_panduan_pdf_bisa_diunduh_dari_pusat_bantuan(): void
    {
        $this->get(route('bantuan'))->assertOk()->assertSee('href="'.asset('panduan/panduan-alumnimap.pdf').'" download', false);
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents(public_path('panduan/panduan-alumnimap.pdf')));
        $this->assertSame(['panduan-alumnimap.pdf'], array_map('basename', File::files(public_path('panduan')))); // versi dengan bagian Admin tidak dipublikasikan
    }

    public function test_kebijakan_privasi_menyebut_penyedia_email(): void
    {
        $this->get(route('privasi'))->assertOk()->assertSee('Google (Gmail)')->assertSee('Lama penyimpanan data: [ISI].');
    }

    public function test_formulir_pendaftaran_membuka_halaman_statis_di_tab_baru(): void
    {
        foreach (['register.alumni', 'register.masyarakat'] as $form) {
            $isi = $this->get(route($form))->assertOk()->getContent();
            foreach (['syarat', 'privasi'] as $rute) {
                $this->assertMatchesRegularExpression('~<a href="'.preg_quote(route($rute), '~').'" target="_blank" rel="noopener"~', $isi, "{$form}: {$rute}");
            }
        }
    }

    public function test_tidak_ada_tautan_kosong(): void
    {
        $usaha = $this->buatUsaha($this->buatAlumni(), 'approved');
        $rute = ['beranda', 'login', 'register.alumni', 'register.masyarakat', 'peta', 'direktori', 'syarat', 'privasi', 'bantuan'];

        foreach ([...array_map(fn ($r) => route($r), $rute), $usaha->url()] as $url) {
            $isi = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('href="#"', $isi, $url);
            $this->assertStringNotContainsString('href=""', $isi, $url);

            // Tautan ke bagian halaman harus punya tujuan.
            preg_match_all('~href="'.preg_quote(url('/'), '~').'/bantuan#([\w-]+)"~', $isi, $m);
            foreach (array_unique($m[1]) as $id) {
                $this->get(route('bantuan'))->assertSee('id="'.$id.'"', false);
            }
        }
        foreach (File::allFiles(resource_path('views')) as $berkas) {
            $this->assertStringNotContainsString('href="#"', $berkas->getContents(), $berkas->getFilename());
        }
    }

    public function test_semua_tautan_footer_bisa_dibuka(): void
    {
        preg_match('~<footer.*</footer>~s', $this->get(route('beranda'))->getContent(), $footer);
        preg_match_all('~href="([^"#]+)~', $footer[0], $m);

        $this->assertContains(route('syarat'), $m[1]);
        $this->assertContains(route('privasi'), $m[1]);
        $this->assertContains(route('bantuan'), $m[1]);
        foreach (array_unique($m[1]) as $url) {
            $this->assertContains($this->get($url)->status(), [200, 302], $url);
        }
    }
}
