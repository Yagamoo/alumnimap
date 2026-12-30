<?php

namespace Tests\Feature\TahapE;

use App\Models\AlumniProfile;
use App\Models\Business;
use App\Support\BerkasPrivat;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

class BerkasPrivatTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\nRAHASIA-UJI\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function pdf(string $nama = 'berkas.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, self::PDF);
    }

    private function daftar(UploadedFile $ijazah)
    {
        return $this->post(route('register.alumni.store'), [
            'nama_lengkap' => 'Andi Saputra', 'email' => 'andi@contoh.id', 'no_wa' => '081234567890',
            'password' => 'Rahasia@1', 'password_confirmation' => 'Rahasia@1', 'nim' => '20.11.0001',
            'program_studi' => 'S1|Informatika', 'tahun_masuk' => '2018', 'tahun_lulus' => '2022', 'ijazah' => $ijazah, 'setuju' => '1',
        ]);
    }

    /** Isi di disk tidak memuat isi asli, tetapi hasil dekripsinya sama. */
    private function assertTerenkripsi(string $path, string $asli = self::PDF): void
    {
        $diDisk = Storage::disk('local')->get($path);
        $this->assertStringNotContainsString('%PDF', $diDisk);
        $this->assertStringNotContainsString('RAHASIA-UJI', $diDisk);
        $this->assertSame($asli, BerkasPrivat::buka($path));
    }

    private function assertTampilPdf($respons): void
    {
        $respons->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(self::PDF, $respons->getContent());
        $cache = $respons->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cache);
        $this->assertStringContainsString('no-store', $cache);
        $this->assertStringStartsWith('inline', $respons->headers->get('Content-Disposition'));
    }

    private function profilDengan(string $path, string $isi): AlumniProfile
    {
        Storage::disk('local')->put($path, $isi);
        $profil = $this->buatAlumni('pending', 'pending');
        $profil->update(['file_ijazah' => $path]);

        return $profil;
    }

    public function test_ijazah_pendaftaran_terenkripsi_dan_bisa_dibuka_admin(): void
    {
        $this->daftar($this->pdf())->assertSessionHasNoErrors();
        $profil = AlumniProfile::where('nim', '20.11.0001')->sole();

        $this->assertStringStartsWith('ijazah/', $profil->file_ijazah);
        $this->assertStringEndsWith('.pdf', $profil->file_ijazah);
        $this->assertTerenkripsi($profil->file_ijazah);
        $sebelum = Storage::disk('local')->allFiles();
        $this->assertTampilPdf($this->actingAs($this->buatAdmin())->get(route('admin.alumni.ijazah', $profil)));
        $this->assertSame($sebelum, Storage::disk('local')->allFiles(), 'hasil dekripsi tidak boleh ditulis ke disk');
    }

    public function test_ijazah_gambar_dikirim_dengan_jenis_yang_benar(): void
    {
        $foto = UploadedFile::fake()->image('ijazah.png', 20, 20);
        $asli = $foto->getContent();
        $this->daftar($foto)->assertSessionHasNoErrors();
        $profil = AlumniProfile::where('nim', '20.11.0001')->sole();

        $this->assertStringEndsWith('.png', $profil->file_ijazah);
        $r = $this->actingAs($this->buatAdmin())->get(route('admin.alumni.ijazah', $profil))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame($asli, $r->getContent());
    }

    public function test_pratinjau_gambar_ijazah_punya_pesan_jika_gagal_dimuat(): void
    {
        $profil = $this->profilDengan('ijazah/a.png', 'rusak');

        $this->actingAs($this->buatAdmin())->get(route('admin.alumni.index', ['pilih' => $profil->id]))->assertOk()
            ->assertSee('x-on:error="gagal = true"', false)->assertSee('Berkas tidak bisa dibuka.');
    }

    public function test_unggah_ulang_ijazah_terenkripsi_dan_berkas_lama_dihapus(): void
    {
        $profil = $this->buatAlumni('rejected', 'pending');
        Storage::disk('local')->put($profil->file_ijazah, self::PDF);
        $lama = $profil->file_ijazah;

        $this->actingAs($profil->user)->post(route('portal.verifikasi-ulang.store'), ['file_ijazah' => $this->pdf()])->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($lama);
        $this->assertTerenkripsi($profil->fresh()->file_ijazah);
    }

    public function test_berkas_yang_tidak_lolos_validasi_tidak_disimpan(): void
    {
        // Berkas unggahan asli, karena berkas tiruan Laravel menebak jenis dari namanya.
        $tmp = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($tmp, '<?php echo 1;');
        $this->daftar(new UploadedFile($tmp, 'ijazah.pdf', null, null, true))->assertSessionHasErrors('ijazah');
        unlink($tmp);

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_nib_terenkripsi_dibuka_pemilik_dan_admin_tetapi_ditolak_untuk_pengguna_lain(): void
    {
        $pemilik = $this->buatAlumni();
        $this->actingAs($pemilik->user)->post(route('portal.usaha.store'), $this->isianUsaha([
            'nomor_nib' => '1234567890123', 'file_nib' => $this->pdf('nib.pdf'),
            'foto_sampul' => UploadedFile::fake()->image('sampul.jpg', 800, 400),
        ]))->assertSessionHasNoErrors();
        $usaha = Business::sole();

        $this->assertStringStartsWith('nib/', $usaha->file_nib);
        $this->assertTerenkripsi($usaha->file_nib);
        $this->assertTampilPdf($this->get(route('portal.usaha.nib', $usaha)));
        $this->assertTampilPdf($this->actingAs($this->buatAdmin())->get(route('admin.usaha.nib', $usaha)));

        $this->actingAs($this->buatAlumni()->user)->get(route('portal.usaha.nib', $usaha))->assertForbidden();
        $this->get(route('admin.usaha.nib', $usaha))->assertForbidden();
        $this->actingAs($this->buatMasyarakat())->get(route('portal.usaha.nib', $usaha))->assertForbidden();
        auth()->logout();
        $this->get(route('portal.usaha.nib', $usaha))->assertRedirect(route('login'));
    }

    public function test_ijazah_hanya_bisa_dibuka_admin(): void
    {
        $profil = $this->profilDengan('ijazah/a.pdf', self::PDF);

        $this->get(route('admin.alumni.ijazah', $profil))->assertRedirect(route('login'));
        foreach ([$profil->user, $this->buatAlumni()->user, $this->buatMasyarakat()] as $user) {
            $this->actingAs($user)->get(route('admin.alumni.ijazah', $profil))->assertForbidden();
        }
    }

    public function test_berkas_lama_yang_belum_terenkripsi_tetap_bisa_dibuka(): void
    {
        $profil = $this->profilDengan('private/ijazah/lama.pdf', self::PDF);

        $this->assertTampilPdf($this->actingAs($this->buatAdmin())->get(route('admin.alumni.ijazah', $profil)));
    }

    public static function berkasRusak(): array
    {
        return [
            'bukan dokumen' => [fn () => 'RAHASIA-UJI acak'],
            'kosong' => [fn () => ''],
            'terpotong' => [fn () => substr(BerkasPrivat::enkripsi(self::PDF), 0, -20)],
            'kunci lain' => [fn () => BerkasPrivat::TANDA.(new Encrypter(str_repeat('k', 32), 'AES-256-CBC'))->encryptString(self::PDF)],
        ];
    }

    #[DataProvider('berkasRusak')]
    public function test_berkas_rusak_atau_kunci_salah_menampilkan_pesan_jelas(callable $isi): void
    {
        $log = [];
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$log) {
            $log[] = $e->message.json_encode($e->context);
        });
        $profil = $this->profilDengan('ijazah/rusak.pdf', $isi());

        $this->actingAs($this->buatAdmin())->get(route('admin.alumni.ijazah', $profil))
            ->assertStatus(422)->assertSee('Berkas tidak bisa dibuka')->assertDontSee('RAHASIA-UJI');

        $this->assertCount(1, $log);
        $this->assertStringNotContainsString('RAHASIA-UJI', $log[0]);
        $this->assertStringNotContainsString(BerkasPrivat::TANDA, $log[0]);
    }

    public function test_berkas_dengan_kunci_lama_tetap_terbuka_lewat_previous_keys(): void
    {
        $lama = Crypt::getKey();
        $isi = BerkasPrivat::enkripsi(self::PDF);
        Crypt::swap((new Encrypter(str_repeat('b', 32), 'AES-256-CBC'))->previousKeys([$lama]));

        $this->assertTampilPdf($this->actingAs($this->buatAdmin())->get(route('admin.alumni.ijazah', $this->profilDengan('ijazah/a.pdf', $isi))));
    }

    private function isiFolder(): array
    {
        return collect(Storage::disk('local')->allFiles())->mapWithKeys(fn ($p) => [$p => Storage::disk('local')->get($p)])->all();
    }

    public function test_perintah_dry_run_tidak_mengubah_berkas(): void
    {
        $this->profilDengan('ijazah/nama-rahasia.pdf', self::PDF);
        $sebelum = $this->isiFolder();

        $this->artisan('berkas:enkripsi', ['--dry-run' => true])->assertSuccessful()
            ->expectsOutputToContain('Akan dienkripsi: 1')->doesntExpectOutputToContain('nama-rahasia');

        $this->assertSame($sebelum, $this->isiFolder());
    }

    public function test_perintah_mengenkripsi_berkas_lama_dan_aman_diulang(): void
    {
        $profil = $this->profilDengan('private/ijazah/lama.pdf', self::PDF);
        Storage::disk('local')->put('ijazah/baru.pdf', BerkasPrivat::enkripsi(self::PDF));
        Storage::disk('local')->put('nib/a.pdf', self::PDF);
        Storage::disk('local')->put('lain/tidak-disentuh.pdf', self::PDF);

        $this->artisan('berkas:enkripsi')->assertSuccessful()
            ->expectsOutputToContain('Dienkripsi: 2')->expectsOutputToContain('Sudah terenkripsi: 1');
        $this->assertTerenkripsi('private/ijazah/lama.pdf');
        $this->assertTerenkripsi('nib/a.pdf');
        $this->assertSame(self::PDF, Storage::disk('local')->get('lain/tidak-disentuh.pdf'));
        $this->assertTampilPdf($this->actingAs($this->buatAdmin())->get(route('admin.alumni.ijazah', $profil)));

        $sesudah = $this->isiFolder();
        $this->assertCount(4, $sesudah);
        $this->artisan('berkas:enkripsi')->assertSuccessful()
            ->expectsOutputToContain('Dienkripsi: 0')->expectsOutputToContain('Sudah terenkripsi: 3');
        $this->assertSame($sesudah, $this->isiFolder());
    }

    public function test_perintah_melewati_dan_melaporkan_berkas_bermasalah(): void
    {
        Storage::disk('local')->put('ijazah/acak.pdf', 'bukan dokumen');
        Storage::disk('local')->put('ijazah/terpotong.pdf', substr(BerkasPrivat::enkripsi(self::PDF), 0, -20));
        $sebelum = $this->isiFolder();

        $this->artisan('berkas:enkripsi')->assertFailed()
            ->expectsOutputToContain('Tidak dikenali: 1')->expectsOutputToContain('Tidak bisa dibuka: 1');

        $this->assertSame($sebelum, $this->isiFolder());
    }

    public function test_keterangan_enkripsi_di_halaman(): void
    {
        $ijazah = 'Berkas ijazah dienkripsi (AES-256) dan hanya bisa dibuka admin.';
        $sandi = 'Kata sandi disimpan dalam bentuk hash.';
        $this->get(route('register.alumni'))->assertSee($ijazah)->assertSee($sandi);
        $this->get(route('register.masyarakat'))->assertSee($sandi);
        $this->actingAs($this->buatAlumni('rejected', 'pending')->user)->get(route('portal.verifikasi-ulang'))->assertSee($ijazah);
    }
}
