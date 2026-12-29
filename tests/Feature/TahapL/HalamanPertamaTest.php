<?php

namespace Tests\Feature\TahapL;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

/** SRS 4.3.1 dan 4.4.1: halaman pertama adalah peta. */
class HalamanPertamaTest extends TestCase
{
    use BuatData, RefreshDatabase;

    public function test_halaman_pertama_adalah_peta_dan_beranda_punya_alamat_sendiri(): void
    {
        $this->get('/')->assertOk()->assertViewIs('peta.index')
            ->assertSee(route('beranda'))->assertSee(route('login'))->assertSee(route('register'));
        $this->get('/beranda')->assertOk()->assertViewIs('landing');
    }

    public function test_alamat_peta_lama_dialihkan_dengan_parameter_yang_sama(): void
    {
        $this->get('/peta')->assertRedirect(url('/'));

        $isi = ['q' => 'Kopi & Teh', 'klaster' => 'kuliner-kafe', 'provinsi' => 'DI Yogyakarta'];
        $tujuan = $this->get('/peta?'.http_build_query($isi))->assertRedirect()->headers->get('Location');
        parse_str(parse_url($tujuan, PHP_URL_QUERY), $sampai);

        $this->assertSame($isi, $sampai);
        $this->assertSame($isi, $this->get($tujuan)->assertOk()->viewData('awal'));
        $this->getJson('/peta/data')->assertOk()->assertJsonStructure(['data', 'total']);
    }

    public function test_parameter_berbentuk_larik_diabaikan(): void
    {
        $this->assertSame([], $this->get('/?q[]=kopi')->assertOk()->viewData('awal'));
    }

    public function test_pencarian_di_beranda_menuju_halaman_pertama(): void
    {
        $this->get('/beranda')->assertSee('<form action="'.route('peta').'" method="GET"', false);
    }

    public function test_masuk_dan_keluar_menuju_halaman_pertama_atau_dashboard(): void
    {
        $masuk = fn ($user) => $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);

        $masuk($this->buatMasyarakat())->assertRedirect(url('/'));
        $this->post(route('logout'))->assertRedirect(url('/'))->assertSessionHas('info');
        $masuk($this->buatAlumni()->user)->assertRedirect(route('portal.dashboard'));
        $this->post(route('logout'))->assertRedirect(url('/'));
        $masuk($this->buatAdmin())->assertRedirect(route('admin.dashboard'));
    }
}
