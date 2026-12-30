<?php

namespace Tests\Feature\TahapA;

use App\Models\AlumniProfile;
use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\BuatData;
use Tests\TestCase;

class FormUsahaTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private AlumniProfile $pemilik;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->pemilik = $this->buatAlumni();
    }

    private function simpanBaru(array $ubah = []): TestResponse
    {
        return $this->actingAs($this->pemilik->user)->post(route('portal.usaha.store'), $this->isianUsaha($ubah));
    }

    private function ubah(Business $usaha, array $ubah = []): TestResponse
    {
        return $this->actingAs($this->pemilik->user)->put(route('portal.usaha.update', $usaha), $this->isianUsaha($ubah));
    }

    private function usahaBerNib(string $status = 'approved'): Business
    {
        Storage::disk('local')->put('nib/lama.pdf', 'isi');

        return $this->buatUsaha($this->pemilik, $status, ['nomor_nib' => '1234567890123', 'file_nib' => 'nib/lama.pdf']);
    }

    // ------------------------------------------------------------ Nama saat edit

    public function test_form_ubah_mengirim_nama_usaha_ke_alpine(): void
    {
        $usaha = $this->buatUsaha($this->pemilik);

        $this->actingAs($this->pemilik->user)->get(route('portal.usaha.edit', $usaha))
            ->assertOk()->assertSee('\u0022nama\u0022:\u0022Kopi Uji Coba\u0022', false);
    }

    public function test_nama_yang_baru_diketik_tetap_ada_setelah_validasi_gagal(): void
    {
        $usaha = $this->buatUsaha($this->pemilik);
        $halaman = route('portal.usaha.edit', $usaha);

        $this->actingAs($this->pemilik->user)->from($halaman)->followingRedirects()
            ->put(route('portal.usaha.update', $usaha), $this->isianUsaha(['nama_usaha' => 'Nama Baru', 'kode_pos' => 'salah']))
            ->assertSee('\u0022nama\u0022:\u0022Nama Baru\u0022', false);
    }

    // ------------------------------------------------------------ Aturan wajib

    public function test_draft_tanpa_klaster_ditolak_dengan_pesan(): void
    {
        $this->simpanBaru(['aksi' => 'draft', 'category_id' => ''])
            ->assertSessionHasErrors(['category_id' => 'Klaster industri wajib dipilih.']);
        $this->assertSame(0, Business::count());
    }

    public function test_draft_dengan_nama_dan_klaster_saja_tersimpan(): void
    {
        $this->actingAs($this->pemilik->user)->post(route('portal.usaha.store'), [
            'aksi' => 'draft', 'nama_usaha' => 'Draft Saya', 'category_id' => $this->buatKategori()->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('draft', Business::sole()->status_verifikasi);
    }

    public function test_alamat_kurang_dari_10_karakter_ditolak_saat_diajukan(): void
    {
        $this->simpanBaru(['alamat_lengkap' => '123456789'])
            ->assertSessionHasErrors(['alamat_lengkap' => 'Alamat lengkap minimal 10 karakter.']);
        $this->simpanBaru(['alamat_lengkap' => '1234567890'])->assertSessionHasNoErrors();
    }

    public function test_alamat_lebih_dari_500_karakter_ditolak(): void
    {
        $this->simpanBaru(['alamat_lengkap' => str_repeat('a', 501)])
            ->assertSessionHasErrors(['alamat_lengkap' => 'Alamat lengkap maksimal 500 karakter.']);
        $this->simpanBaru(['alamat_lengkap' => str_repeat('a', 500)])->assertSessionHasNoErrors();
    }

    public function test_koordinat_di_luar_indonesia_ditolak_dengan_pesan_indonesia(): void
    {
        $this->simpanBaru(['latitude' => 50])
            ->assertSessionHasErrors(['latitude' => 'Titik peta (latitude) di luar wilayah Indonesia.']);
    }

    public function test_usaha_approved_tidak_bisa_disimpan_tanpa_alamat_dan_koordinat(): void
    {
        $usaha = $this->buatUsaha($this->pemilik);

        $this->ubah($usaha, ['aksi' => 'draft', 'alamat_lengkap' => '', 'latitude' => '', 'longitude' => ''])
            ->assertSessionHasErrors(['alamat_lengkap', 'latitude', 'longitude']);
        $this->assertNotNull($usaha->fresh()->latitude);
    }

    public function test_tombol_simpan_mengikuti_status_usaha(): void
    {
        $this->actingAs($this->pemilik->user);

        $this->get(route('portal.usaha.edit', $this->buatUsaha($this->pemilik)))
            ->assertSee('Simpan Perubahan')->assertDontSee('Simpan Draft');
        $this->get(route('portal.usaha.edit', $this->buatUsaha($this->pemilik, 'draft')))
            ->assertSee('Simpan Draft')->assertDontSee('Simpan Perubahan');
    }

    // ------------------------------------------------------------ Foto

    public function test_foto_sampul_maksimal_3_mb(): void
    {
        $this->simpanBaru(['foto_sampul' => UploadedFile::fake()->image('a.jpg')->size(3073)])
            ->assertSessionHasErrors(['foto_sampul' => 'Ukuran foto sampul maksimal 3 MB.']);
        $this->simpanBaru(['foto_sampul' => UploadedFile::fake()->image('a.jpg')->size(3072)])->assertSessionHasNoErrors();
    }

    public function test_foto_sampul_webp_ditolak(): void
    {
        $this->simpanBaru(['foto_sampul' => UploadedFile::fake()->image('a.webp')])->assertSessionHasErrors('foto_sampul');
    }

    public function test_logo_dan_galeri_maksimal_2_mb_dengan_pesan_indonesia(): void
    {
        $this->simpanBaru([
            'logo' => UploadedFile::fake()->image('a.jpg')->size(2049),
            'galeri' => [UploadedFile::fake()->image('b.jpg')->size(2049)],
        ])->assertSessionHasErrors([
            'logo' => 'Ukuran logo maksimal 2 MB.',
            'galeri.0' => 'Ukuran setiap foto galeri maksimal 2 MB.',
        ]);
    }

    // ------------------------------------------------------------ NIB

    public function test_usaha_bisa_diajukan_tanpa_nib(): void
    {
        $this->simpanBaru()->assertSessionHasNoErrors();

        $this->assertSame('pending', Business::sole()->status_verifikasi);
    }

    public function test_nomor_nib_tanpa_berkas_ditolak(): void
    {
        $this->simpanBaru(['nomor_nib' => '1234567890123'])->assertSessionHasErrors('file_nib');
    }

    public function test_berkas_nib_tanpa_nomor_ditolak(): void
    {
        $this->simpanBaru(['file_nib' => UploadedFile::fake()->create('nib.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('nomor_nib');
    }

    public function test_mengosongkan_nib_menghapus_berkas_dan_memicu_verifikasi_ulang(): void
    {
        $usaha = $this->usahaBerNib();

        $this->ubah($usaha, ['nomor_nib' => ''])->assertSessionHasNoErrors();

        $usaha->refresh();
        $this->assertNull($usaha->nomor_nib);
        $this->assertNull($usaha->file_nib);
        $this->assertSame('pending', $usaha->status_verifikasi);
        Storage::disk('local')->assertMissing('nib/lama.pdf');
    }

    public function test_menambah_nib_memicu_verifikasi_ulang(): void
    {
        $usaha = $this->buatUsaha($this->pemilik);

        $this->ubah($usaha, ['nomor_nib' => '1234567890123', 'file_nib' => UploadedFile::fake()->create('nib.pdf', 10, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $this->assertSame('pending', $usaha->fresh()->status_verifikasi);
    }

    public function test_mengganti_nomor_nib_memicu_verifikasi_ulang(): void
    {
        $usaha = $this->usahaBerNib();

        $this->ubah($usaha, ['nomor_nib' => '9999999999999'])->assertSessionHasNoErrors();

        $this->assertSame('pending', $usaha->fresh()->status_verifikasi);
    }

    public function test_perubahan_kecil_tidak_memicu_verifikasi_ulang(): void
    {
        $usaha = $this->usahaBerNib();

        $this->ubah($usaha, ['nomor_nib' => '1234567890123', 'slogan' => 'Slogan baru'])->assertSessionHasNoErrors();

        $this->assertSame('approved', $usaha->fresh()->status_verifikasi);
        Storage::disk('local')->assertExists('nib/lama.pdf');
    }

    public function test_ajukan_dari_daftar_tidak_butuh_nib(): void
    {
        $usaha = $this->buatUsaha($this->pemilik, 'draft');

        $this->actingAs($this->pemilik->user)->post(route('portal.usaha.ajukan', $usaha));

        $this->assertSame('pending', $usaha->fresh()->status_verifikasi);
    }

    public function test_ajukan_dari_daftar_memakai_syarat_yang_sama_dengan_form(): void
    {
        $kasus = [
            ['bentuk_usaha' => null], ['provinsi' => null], ['kota_kabupaten' => null], ['longitude' => null],
            ['alamat_lengkap' => 'pendek'], ['deskripsi' => 'terlalu pendek'], ['nomor_nib' => '1234567890123'],
        ];
        foreach ($kasus as $atribut) {
            $usaha = $this->buatUsaha($this->pemilik, 'draft', $atribut);

            $this->actingAs($this->pemilik->user)->post(route('portal.usaha.ajukan', $usaha))->assertSessionHas('error');

            $this->assertSame('draft', $usaha->fresh()->status_verifikasi, 'Lolos tanpa: '.json_encode($atribut));
        }
    }

    public function test_kelengkapan_100_persen_tanpa_nib(): void
    {
        $usaha = $this->buatUsaha($this->pemilik, 'approved', [
            'tahun_berdiri' => 2020, 'jumlah_karyawan' => '1-5', 'deskripsi' => str_repeat('a', 100),
            'logo_bisnis' => 'logo.jpg', 'email_bisnis' => 'a@b.id',
        ]);

        $this->assertSame(['persen' => 100, 'kurang' => []], $usaha->kelengkapan());
    }
}
