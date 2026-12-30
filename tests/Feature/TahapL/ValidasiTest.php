<?php

namespace Tests\Feature\TahapL;

use App\Models\AlumniProfile;
use App\Models\Business;
use App\Models\CartItem;
use App\Models\Masyarakat;
use App\Models\Order;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

/** SRS 6.1.a.1, 6.1.a.7, 6.1.c.1, dan 6.1.e.3, tepat di batas dan satu langkah di luarnya. */
class ValidasiTest extends TestCase
{
    use BuatData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function daftar(array $ubah = []): TestResponse
    {
        return $this->post(route('register.masyarakat.store'), [
            'nama' => 'Siti Rahmawati', 'email' => 'siti@contoh.id', 'no_telp' => '081234567890', 'gender' => 'P',
            'password' => 'Rahasia@1', 'password_confirmation' => 'Rahasia@1', 'setuju' => '1', ...$ubah,
        ]);
    }

    private function daftarAlumni(array $ubah = []): TestResponse
    {
        return $this->post(route('register.alumni.store'), [
            'nama_lengkap' => 'Andi Prasetyo', 'email' => 'andi@contoh.id', 'no_wa' => '081234567890',
            'password' => 'Rahasia@1', 'password_confirmation' => 'Rahasia@1',
            'nim' => '17.11.1402', 'program_studi' => 'S1|Informatika', 'tahun_masuk' => 2017, 'tahun_lulus' => 2021,
            'ijazah' => UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf'), 'setuju' => '1', ...$ubah,
        ]);
    }

    private function pesan(User $pembeli, string $nomor): TestResponse
    {
        $produk = $this->buatProduk($this->buatUsaha($this->buatAlumni()), ['stock' => 5]);
        CartItem::create(['user_id' => $pembeli->id, 'product_id' => $produk->id, 'jumlah' => 1]);
        $hal = $this->actingAs($pembeli)->get(route('checkout'));

        return $this->post(route('checkout.store'), [
            'nama_pembeli' => 'Budi', 'no_wa_pembeli' => $nomor, 'metode_penyerahan' => 'pickup',
            'sidik' => $hal->viewData('ringkasan')['sidik'], 'kunci' => $hal->viewData('kunci'),
        ]);
    }

    /** @return array<string, array{string, string|null}> isian => nomor yang disimpan, null jika ditolak */
    public static function nomor(): array
    {
        return [
            '08, 9 digit' => ['081234567', null],
            '08, 10 digit' => ['0812345678', '62812345678'],
            '08, 15 digit' => ['081234567890123', '6281234567890123'],
            '08, 16 digit' => ['0812345678901234', null],
            '62, 9 digit' => ['628123456', null],
            '62, 10 digit' => ['6281234567', '6281234567'],
            '62, 15 digit' => ['628123456789012', '628123456789012'],
            '62, 16 digit' => ['6281234567890123', null],
            '8 dihitung sebagai 62, 9 digit' => ['8123456', null],
            '8 dihitung sebagai 62, 10 digit' => ['81234567', '6281234567'],
            '8 dihitung sebagai 62, 15 digit' => ['8123456789012', '628123456789012'],
            '8 dihitung sebagai 62, 16 digit' => ['81234567890123', null],
            'spasi dan tanda hubung' => ['0812-3456 7890', '6281234567890'],
            '+62' => ['+62 812-3456-7890', '6281234567890'],
            '+62 lalu 08' => ['+62 0812-3456-7890', '6281234567890'],
            'telepon rumah' => ['0211234567', null],
            'awalan lain' => ['12345678901', null],
            'huruf di tengah' => ['08123abc4567', null],
            'huruf di belakang' => ['081234567890x', null],
            'tanda plus di tengah' => ['0812+34567890', null],
            'kosong' => ['', null],
        ];
    }

    #[DataProvider('nomor')]
    public function test_nomor_whatsapp_di_pendaftaran_dan_checkout(string $isian, ?string $disimpan): void
    {
        $periksa = fn (TestResponse $r, string $kolom) => $disimpan ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors($kolom);

        $periksa($this->daftar(['no_telp' => $isian]), 'no_telp');
        $this->assertSame($disimpan, Masyarakat::value('no_telp'));
        auth()->logout();

        $periksa($this->daftarAlumni(['no_wa' => $isian]), 'no_wa');
        $this->assertSame($disimpan, AlumniProfile::value('no_wa'));
        auth()->logout();

        $periksa($this->pesan($this->buatMasyarakat(), $isian), 'no_wa_pembeli');
        $this->assertSame($disimpan, Order::value('no_wa_pembeli'));
    }

    public function test_nomor_terpanjang_muat_di_kolom_dan_bisa_disimpan_lagi(): void
    {
        $profil = $this->buatAlumni();
        $isian = ['nama_lengkap' => 'Andi', 'email' => $profil->user->email, 'nim' => $profil->nim, 'program_studi' => 'S1|Informatika', 'tahun_masuk' => 2016, 'tahun_lulus' => 2020];
        $this->actingAs($this->buatAdmin());

        foreach (['081234567890123', '0812345678', '6281234567', '628123456789012'] as $nomor) {
            $this->put(route('admin.data.akun.update', $profil->user), [...$isian, 'no_wa' => $nomor])->assertSessionHasNoErrors();
            $simpan = $profil->fresh()->no_wa;
            $this->assertLessThanOrEqual(20, strlen($simpan));

            // Formulir ubah menampilkan nomor yang tetap lolos saat disimpan tanpa perubahan.
            $this->get(route('admin.data.akun.edit', $profil->user))->assertSee('value="'.Phone::tampil($simpan).'"', false);
            $this->put(route('admin.data.akun.update', $profil->user), [...$isian, 'no_wa' => Phone::tampil($simpan)])->assertSessionHasNoErrors();
            $this->assertSame($simpan, $profil->fresh()->no_wa);
        }
    }

    public function test_nomor_yang_diketik_tetap_tampil_jika_isian_lain_salah(): void
    {
        $this->from(route('register.masyarakat'))->daftar(['no_telp' => '081234567890123', 'nama' => '']);

        $this->get(route('register.masyarakat'))->assertSee('value="081234567890123"', false);
    }

    public function test_akun_lama_dengan_data_yang_tidak_sah_tetap_bisa_masuk(): void
    {
        $user = User::factory()->create(['email' => 'lama@kampus']);
        $user->masyarakat()->create(['nama' => 'Akun Lama', 'no_telp' => '6221', 'gender' => 'L']);

        $this->post(route('login.store'), ['login' => 'lama@kampus', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk();
    }

    public function test_email_harus_punya_domain_lengkap(): void
    {
        foreach (['nama@domain', 'nama@domain.', 'nama@.com', 'nama@domain..com', 'nama@domain.c', 'nama', 'nama@domain.com spasi'] as $email) {
            $this->daftar(['email' => $email])->assertSessionHasErrors('email');
            $this->daftarAlumni(['email' => $email])->assertSessionHasErrors('email');
        }
        $this->assertSame(0, User::count());

        $this->daftar(['email' => 'Nama.Saya+uji@students.amikom.ac.id'])->assertSessionHasNoErrors();
        $this->assertSame('nama.saya+uji@students.amikom.ac.id', User::value('email'));
    }

    public function test_email_bisnis_harus_punya_domain_lengkap(): void
    {
        $this->actingAs($this->buatAlumni()->user);

        $this->post(route('portal.usaha.store'), $this->isianUsaha(['email_bisnis' => 'toko@domain']))->assertSessionHasErrors('email_bisnis');
        $this->post(route('portal.usaha.store'), $this->isianUsaha(['email_bisnis' => 'toko@domain.com']))->assertSessionHasNoErrors();
        $this->post(route('portal.usaha.store'), $this->isianUsaha(['email_bisnis' => '']))->assertSessionHasNoErrors();
    }

    public function test_nama_usaha_menolak_emoji_dan_tag(): void
    {
        $this->actingAs($this->buatAlumni()->user);
        $kirim = fn (string $nama) => $this->post(route('portal.usaha.store'), $this->isianUsaha(['nama_usaha' => $nama]));

        foreach (['Kopi 😀', '<b>Kopi</b>', 'Kopi > Teh', 'Kopi < Teh', "Kopi\tSusu", 'Kopi {Susu}', 'Ko', str_repeat('a', 151)] as $nama) {
            $kirim($nama)->assertSessionHasErrors('nama_usaha');
        }
        $sah = ['Kopi & Teh, No. 1', "Dapur Bu Nur'aini", 'Percetakan A-Z / Sablon (Sleman)', 'Café 24', 'Abc', str_repeat('a', 150)];
        foreach ($sah as $nama) {
            $kirim($nama)->assertSessionHasNoErrors();
        }
        $this->assertSame($sah, Business::orderBy('id')->pluck('nama_usaha')->all());
    }
}
