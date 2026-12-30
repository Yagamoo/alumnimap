<?php

namespace Tests\Feature\TahapB;

use App\Models\AlumniProfile;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\BuatData;
use Tests\TestCase;

class KelolaDataTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private AlumniProfile $pemilik;

    private Business $usaha;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->pemilik = $this->buatAlumni();
        $this->usaha = $this->buatUsaha($this->pemilik);
        $this->admin = $this->buatAdmin();
        $this->actingAs($this->admin);
    }

    private function isianAlumni(array $ubah = []): array
    {
        return [
            'nama_lengkap' => $this->pemilik->nama_lengkap, 'email' => $this->pemilik->user->email, 'no_wa' => $this->pemilik->no_wa,
            'nim' => $this->pemilik->nim, 'program_studi' => 'S1|Informatika', 'tahun_masuk' => 2016, 'tahun_lulus' => 2020,
            ...$ubah,
        ];
    }

    private function simpanUsaha(array $ubah = [])
    {
        return $this->put(route('admin.data.usaha.update', $this->usaha), $this->isianUsaha($ubah));
    }

    // ------------------------------------------------------------ Hak akses

    public function test_selain_admin_ditolak_403(): void
    {
        $rute = [
            ['get', route('admin.data.akun.edit', $this->pemilik->user)], ['put', route('admin.data.akun.update', $this->pemilik->user)],
            ['delete', route('admin.data.akun.hapus', $this->pemilik->user)],
            ['get', route('admin.data.usaha.edit', $this->usaha)], ['put', route('admin.data.usaha.update', $this->usaha)],
            ['delete', route('admin.data.usaha.hapus', $this->usaha)],
            ['post', route('admin.data.usaha.unggulan', $this->usaha)], ['delete', route('admin.data.usaha.cabut-unggulan', $this->usaha)],
        ];

        foreach ([$this->pemilik->user, $this->buatMasyarakat()] as $user) {
            foreach ($rute as [$metode, $url]) {
                $this->actingAs($user)->{$metode}($url, ['alasan' => 'Alasan yang sah'])->assertForbidden();
            }
        }
        auth()->logout();
        $this->delete(route('admin.data.usaha.hapus', $this->usaha))->assertRedirect(route('login'));

        $this->assertNotSoftDeleted($this->usaha);
        $this->assertFalse($this->usaha->fresh()->is_featured);
    }

    // ------------------------------------------------------------ Unggulan

    public function test_admin_menetapkan_dan_mencabut_unggulan(): void
    {
        $this->post(route('admin.data.usaha.unggulan', $this->usaha))->assertSessionHas('success');
        $this->assertTrue($this->usaha->fresh()->is_featured);

        $this->delete(route('admin.data.usaha.cabut-unggulan', $this->usaha))->assertSessionHas('success');
        $this->assertFalse($this->usaha->fresh()->is_featured);

        $this->assertSame(['usaha.unggulan', 'usaha.cabut_unggulan'], AuditLog::orderBy('id')->pluck('aksi')->all());
    }

    public function test_hanya_usaha_approved_yang_bisa_jadi_unggulan(): void
    {
        foreach (['draft', 'pending', 'rejected', 'suspended'] as $status) {
            $usaha = $this->buatUsaha($this->pemilik, $status);
            $this->post(route('admin.data.usaha.unggulan', $usaha))->assertSessionHas('error');
            $this->assertFalse($usaha->fresh()->is_featured);
        }
        $this->assertSame(0, AuditLog::count());
    }

    // ------------------------------------------------------------ Ubah alumni

    public function test_admin_mengubah_data_alumni_dan_kolomnya_tercatat_tanpa_nilai(): void
    {
        $this->get(route('admin.data.akun.edit', $this->pemilik->user))->assertOk()->assertSee($this->pemilik->nim);

        $this->put(route('admin.data.akun.update', $this->pemilik->user), $this->isianAlumni(['email' => 'baru@contoh.id', 'no_wa' => '0899-8888-7777']))
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('baru@contoh.id', $this->pemilik->user->fresh()->email);
        $this->assertSame('6289988887777', $this->pemilik->fresh()->no_wa);
        $log = AuditLog::sole();
        $this->assertSame('alumni.ubah', $log->aksi);
        $this->assertStringContainsString('email, no_wa', $log->keterangan);
        foreach (['baru@contoh.id', '6289988887777', '6281234567890', 'nim'] as $tidakBoleh) {
            $this->assertStringNotContainsString($tidakBoleh, $log->keterangan);
        }
    }

    public function test_ubah_alumni_memakai_validasi_registrasi(): void
    {
        $lain = $this->buatAlumni();

        $this->put(route('admin.data.akun.update', $this->pemilik->user), $this->isianAlumni([
            'nama_lengkap' => 'Andi123', 'email' => $lain->user->email, 'nim' => $lain->nim, 'no_wa' => '12', 'tahun_lulus' => 2010,
        ]))->assertSessionHasErrors(['nama_lengkap', 'email', 'nim', 'no_wa', 'tahun_lulus']);

        $this->assertSame(0, AuditLog::count());
    }

    public function test_simpan_tanpa_perubahan_tidak_dicatat(): void
    {
        $this->put(route('admin.data.akun.update', $this->pemilik->user), $this->isianAlumni())->assertSessionHas('info');

        $this->assertSame(0, AuditLog::count());
    }

    // ------------------------------------------------------------ Ubah usaha

    public function test_admin_mengubah_usaha_approved_tanpa_verifikasi_ulang(): void
    {
        $this->get(route('admin.data.usaha.edit', $this->usaha))->assertOk()->assertSee('Simpan Perubahan');

        $this->simpanUsaha(['nama_usaha' => 'Nama Dari Admin', 'latitude' => -7.8, 'kontak_bisnis' => '089988887777'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->usaha->refresh();
        $this->assertSame('Nama Dari Admin', $this->usaha->nama_usaha);
        $this->assertSame('approved', $this->usaha->status_verifikasi);
        $this->assertSame($this->pemilik->id, $this->usaha->alumni_id);

        $log = AuditLog::sole();
        $this->assertSame('usaha.ubah', $log->aksi);
        foreach (['nama_usaha', 'latitude', 'kontak_bisnis'] as $kolom) {
            $this->assertStringContainsString($kolom, $log->keterangan);
        }
        $this->assertStringNotContainsString('deskripsi', $log->keterangan);
        $this->assertStringNotContainsString('6289988887777', $log->keterangan);
    }

    public function test_nomor_nib_tidak_tersimpan_di_audit_log(): void
    {
        $this->simpanUsaha(['nomor_nib' => '1234567890123', 'file_nib' => UploadedFile::fake()->create('nib.pdf', 10, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $log = AuditLog::sole();
        $this->assertStringContainsString('nomor_nib, file_nib', $log->keterangan);
        $this->assertStringNotContainsString('1234567890123', $log->keterangan);
        $this->assertStringNotContainsString('.pdf', $log->keterangan);
    }

    public function test_admin_tidak_bisa_mengosongkan_data_wajib_usaha_aktif(): void
    {
        foreach (['approved', 'pending', 'suspended'] as $status) {
            $this->usaha->update(['status_verifikasi' => $status]);
            $this->simpanUsaha(['aksi' => 'draft', 'alamat_lengkap' => '', 'latitude' => ''])
                ->assertSessionHasErrors(['alamat_lengkap', 'latitude']);
        }
    }

    public function test_simpan_usaha_tanpa_perubahan_tidak_dicatat(): void
    {
        $this->simpanUsaha(['slogan' => 'Awal']);
        AuditLog::query()->delete();

        $this->simpanUsaha(['slogan' => 'Awal'])->assertSessionHas('info');

        $this->assertSame(0, AuditLog::count());
    }

    // ------------------------------------------------------------ Hapus usaha

    public function test_admin_menghapus_usaha_dengan_alasan(): void
    {
        $this->delete(route('admin.data.usaha.hapus', $this->usaha))->assertSessionHasErrors('alasan');
        $this->assertNotSoftDeleted($this->usaha);

        $this->delete(route('admin.data.usaha.hapus', $this->usaha), ['alasan' => 'Usaha fiktif'])->assertSessionHas('success');
        $this->assertSoftDeleted($this->usaha);
        $this->assertStringContainsString('Usaha fiktif', AuditLog::where('aksi', 'usaha.hapus')->sole()->keterangan);
    }
}
