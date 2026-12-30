<?php

namespace Tests\Feature\TahapA;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

class RegistrasiTest extends TestCase
{
    use BuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function daftarAlumni(array $ubah = []): TestResponse
    {
        return $this->post(route('register.alumni.store'), [
            'nama_lengkap' => 'Andi Prasetyo, S.Kom.', 'email' => 'andi@contoh.id', 'no_wa' => '081234567890',
            'password' => 'Rahasia@1', 'password_confirmation' => 'Rahasia@1',
            'nim' => '17.11.1402', 'program_studi' => 'S1|Informatika', 'tahun_masuk' => 2017, 'tahun_lulus' => 2021,
            'ijazah' => UploadedFile::fake()->create('ijazah.pdf', 2048, 'application/pdf'), 'setuju' => '1',
            ...$ubah,
        ]);
    }

    private function daftarMasyarakat(array $ubah = []): TestResponse
    {
        return $this->post(route('register.masyarakat.store'), [
            'nama' => 'Siti Rahmawati', 'email' => 'siti@contoh.id', 'no_telp' => '081234567890', 'gender' => 'P',
            'password' => 'Rahasia@1', 'password_confirmation' => 'Rahasia@1', 'setuju' => '1',
            ...$ubah,
        ]);
    }

    public function test_alumni_dengan_ijazah_2_mb_diterima(): void
    {
        $this->daftarAlumni()->assertSessionHasNoErrors();

        $this->assertSame('pending', User::where('email', 'andi@contoh.id')->sole()->status_akun);
    }

    public function test_ijazah_lebih_dari_2_mb_ditolak(): void
    {
        $this->daftarAlumni(['ijazah' => UploadedFile::fake()->create('ijazah.pdf', 2049, 'application/pdf')])
            ->assertSessionHasErrors(['ijazah' => 'Ukuran berkas maksimal 2 MB.']);
        $this->get(route('register.alumni'))->assertSee('Maksimal: 2 MB')->assertDontSee('5 MB');
    }

    public function test_unggah_ulang_ijazah_maksimal_2_mb(): void
    {
        $profil = $this->buatAlumni('rejected', 'pending');
        $this->actingAs($profil->user);

        $this->post(route('portal.verifikasi-ulang.store'), ['file_ijazah' => UploadedFile::fake()->create('a.pdf', 2049, 'application/pdf')])
            ->assertSessionHasErrors(['file_ijazah' => 'Ukuran berkas maksimal 2 MB.']);
        $this->assertSame('rejected', $profil->fresh()->status_verifikasi);

        $this->post(route('portal.verifikasi-ulang.store'), ['file_ijazah' => UploadedFile::fake()->create('a.pdf', 2048, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $this->assertSame('pending', $profil->fresh()->status_verifikasi);
    }

    public static function sandiLemah(): array
    {
        return [
            'tanpa karakter khusus' => ['Rahasia12'],
            'spasi bukan karakter khusus' => ['Rahasia 12'],
            'tanpa huruf besar' => ['rahasia@1'],
            'tanpa huruf kecil' => ['RAHASIA@1'],
            'tanpa angka' => ['Rahasia@@'],
            '7 karakter' => ['Rahas@1'],
            '65 karakter' => ['Rahasia@1'.str_repeat('a', 56)],
        ];
    }

    #[DataProvider('sandiLemah')]
    public function test_kata_sandi_lemah_ditolak(string $sandi): void
    {
        $ubah = ['password' => $sandi, 'password_confirmation' => $sandi];

        $this->daftarAlumni($ubah)->assertSessionHasErrors('password');
        $this->daftarMasyarakat($ubah)->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_kata_sandi_64_karakter_diterima(): void
    {
        $sandi = 'Rahasia@1'.str_repeat('a', 55);

        $this->daftarMasyarakat(['password' => $sandi, 'password_confirmation' => $sandi])->assertSessionHasNoErrors();
    }

    public static function namaSah(): array
    {
        return [['Andi Prasetyo, S.Kom.'], ["Nur Ma'ruf"], ['Siti Al-Fatih'], ['José Müller'], [str_repeat('a', 150)]];
    }

    #[DataProvider('namaSah')]
    public function test_nama_sah_diterima(string $nama): void
    {
        $this->daftarMasyarakat(['nama' => $nama])->assertSessionHasNoErrors();
    }

    public static function namaTidakSah(): array
    {
        return [['Budi123'], ['Budi <b>'], ['Budi_S'], ['.,-'], [str_repeat('a', 151)]];
    }

    #[DataProvider('namaTidakSah')]
    public function test_nama_tidak_sah_ditolak(string $nama): void
    {
        $this->daftarAlumni(['nama_lengkap' => $nama])->assertSessionHasErrors('nama_lengkap');
        $this->daftarMasyarakat(['nama' => $nama])->assertSessionHasErrors('nama');
    }
}
