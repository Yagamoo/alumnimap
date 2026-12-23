<?php

namespace Tests\Feature\TahapA;

use App\Models\AlumniProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\BuatData;
use Tests\TestCase;

class KunciLoginTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const TERKUNCI = 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.';

    private const SALAH = 'NIM/email atau kata sandi tidak sesuai.';

    private AlumniProfile $profil;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        $this->profil = $this->buatAlumni();
    }

    private function masuk(string $login, string $sandi = 'salah', string $ip = '127.0.0.1'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post(route('login.store'), ['login' => $login, 'password' => $sandi]);
    }

    private function gagal(int $kali, ?string $login = null): void
    {
        for ($i = 0; $i < $kali; $i++) {
            $this->masuk($login ?? $this->profil->user->email)->assertSessionHasErrors(['login' => self::SALAH]);
        }
    }

    public function test_akun_terkunci_pada_kegagalan_kelima_walau_sandi_benar(): void
    {
        $this->gagal(4);
        $this->masuk($this->profil->user->email)->assertSessionHasErrors(['login' => self::TERKUNCI]);

        $this->masuk($this->profil->user->email, 'password')->assertSessionHasErrors(['login' => self::TERKUNCI]);
        $this->assertGuest();
    }

    public function test_email_dan_nim_memakai_hitungan_yang_sama_dari_ip_mana_pun(): void
    {
        $email = $this->profil->user->email;
        $this->masuk($email, ip: '10.0.0.1');
        $this->masuk($this->profil->nim, ip: '10.0.0.2');
        $this->masuk(strtoupper($email), ip: '10.0.0.3');
        $this->masuk($this->profil->nim, ip: '10.0.0.4');

        $this->masuk($email, ip: '10.0.0.5')->assertSessionHasErrors(['login' => self::TERKUNCI]);
        $this->masuk($this->profil->nim, 'password', '10.0.0.6')->assertSessionHasErrors(['login' => self::TERKUNCI]);
    }

    public function test_kunci_dihitung_sejak_kegagalan_kelima(): void
    {
        $this->gagal(4);
        $this->travel(10)->minutes();
        $this->masuk($this->profil->user->email)->assertSessionHasErrors(['login' => self::TERKUNCI]);

        $this->travel(14)->minutes();
        $this->masuk($this->profil->user->email, 'password')
            ->assertSessionHasErrors(['login' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 1 menit.']);

        $this->travel(61)->seconds();
        $this->masuk($this->profil->user->email, 'password')->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_login_berhasil_mengulang_hitungan(): void
    {
        $this->gagal(4);
        $this->masuk($this->profil->user->email, 'password');
        $this->assertAuthenticated();
        $this->post(route('logout'));

        $this->gagal(4);
    }

    public function test_akun_lain_tidak_ikut_terkunci(): void
    {
        $this->gagal(4);
        $this->masuk($this->profil->user->email);

        $this->masuk($this->buatMasyarakat()->email, 'password')->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_akun_tidak_terdaftar_mendapat_pesan_yang_sama(): void
    {
        foreach (['tidakada@contoh.id', '99.99.9999', str_repeat('x', 255)] as $login) {
            $this->gagal(4, $login);
            $this->masuk($login)->assertSessionHasErrors(['login' => self::TERKUNCI]);
        }
    }
}
