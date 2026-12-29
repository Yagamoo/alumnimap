<?php

namespace Tests\Feature\TahapL;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class MenuDanFormTest extends TestCase
{
    use BuatData, RefreshDatabase;

    /** SRS 5.1.1 butir c. Alamatnya tidak berubah. */
    public function test_nama_menu_mengikuti_srs(): void
    {
        $this->get('/')->assertSeeInOrder(['<title>Eksplor Peta', 'Eksplor Peta', 'Beranda', 'Forum B2B'], false);

        $this->actingAs($this->buatAlumni()->user);
        $this->get('/')->assertSee('Dashboard Usaha');
        $this->get('/portal')->assertOk()->assertSeeInOrder(['Dashboard Usaha', 'Katalog Produk', 'Voucher Promo', 'Forum B2B', 'Eksplor Peta']);
        $this->get('/portal/produk')->assertSee('<title>Katalog Produk', false);
        $this->get('/portal/voucher')->assertSee('<title>Voucher Promo', false);
        $this->get('/bantuan')->assertSee('Katalog Produk')->assertSee('Voucher Promo')->assertSee('Dashboard Usaha');
    }

    public function test_hanya_satu_menu_yang_aktif_di_halaman_tambah_usaha(): void
    {
        $isi = $this->actingAs($this->buatAlumni()->user)->get(route('portal.usaha.create'))->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<a href="[^"]*" class="[^"]*bg-purple-900 text-white"/', $isi));
    }

    /** Tanpa JavaScript, formulir tetap bisa dikirim dan server yang memeriksa. */
    public function test_tombol_daftar_tidak_mati_di_html_awal(): void
    {
        foreach (['register.alumni', 'register.masyarakat'] as $rute) {
            $isi = $this->get(route($rute))->assertSee('x-data="formDaftar"', false)->assertSee('Periksa lagi format email Anda.')->getContent();
            $this->assertDoesNotMatchRegularExpression('/<button[^>]*\sdisabled[\s>]/', $isi);
        }
    }
}
