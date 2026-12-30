<?php

namespace Tests\Feature\TahapB;

use App\Models\AlumniProfile;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessReport;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\BuatData;
use Tests\TestCase;

class HapusAkunTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private AlumniProfile $pemilik;

    private Business $usaha;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pemilik = $this->buatAlumni();
        $this->usaha = $this->buatUsaha($this->pemilik, 'approved', ['nama_usaha' => 'Usaha Milik Terhapus']);
        $this->admin = $this->buatAdmin();
    }

    private function hapus(User $user, array $data = ['alasan' => 'Melanggar ketentuan'])
    {
        return $this->actingAs($this->admin)->delete(route('admin.data.akun.hapus', $user), $data);
    }

    public function test_alasan_wajib_dan_penghapusan_tercatat(): void
    {
        $this->hapus($this->pemilik->user, [])->assertSessionHasErrors('alasan');
        $this->assertNotSoftDeleted($this->pemilik->user);

        $this->hapus($this->pemilik->user)->assertSessionHas('success');
        $this->assertSoftDeleted($this->pemilik->user);
        $this->assertStringContainsString('Melanggar ketentuan', AuditLog::where('aksi', 'akun.hapus')->sole()->keterangan);
    }

    public function test_akun_admin_tidak_bisa_dihapus(): void
    {
        foreach ([$this->admin, $this->buatAdmin()] as $admin) {
            $this->hapus($admin)->assertSessionHas('error');
            $this->assertNotSoftDeleted($admin);
        }
    }

    public function test_usaha_hilang_dari_semua_halaman_publik(): void
    {
        $this->hapus($this->pemilik->user);
        auth()->logout();

        $this->getJson(route('peta.data'))->assertJsonPath('total', 0);
        $this->get(route('direktori'))->assertOk()->assertDontSee('Usaha Milik Terhapus');
        $this->get(route('beranda'))->assertOk()->assertDontSee('Usaha Milik Terhapus');
        $this->get($this->usaha->url())->assertNotFound();
        $this->assertDatabaseHas('businesses', ['id' => $this->usaha->id]);
    }

    public function test_akun_terhapus_tidak_bisa_login_dengan_email_maupun_nim(): void
    {
        $this->hapus($this->pemilik->user);
        auth()->logout();

        foreach ([$this->pemilik->user->email, $this->pemilik->nim] as $login) {
            $this->post(route('login.store'), ['login' => $login, 'password' => 'password'])
                ->assertSessionHasErrors(['login' => 'NIM/email atau kata sandi tidak sesuai.']);
            $this->assertGuest();
        }
    }

    public function test_sesi_aktif_akun_terhapus_berakhir(): void
    {
        $user = $this->pemilik->user;
        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);
        $this->get(route('portal.dashboard'))->assertOk();
        DB::table('sessions')->insert(['id' => 'sesi-lain', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $sesi = session()->all();

        $this->hapus($user);
        auth()->forgetGuards();

        $this->withSession($sesi)->get(route('portal.dashboard'))->assertRedirect(route('login'));
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lain']);
    }

    public function test_usaha_milik_akun_terhapus_tidak_bisa_disetujui_atau_diaktifkan(): void
    {
        $satu = $this->buatUsaha($this->pemilik, 'pending');
        $dua = $this->buatUsaha($this->pemilik, 'suspended');
        $this->pemilik->user->delete(); // usahanya sengaja dibiarkan untuk menguji pengaman
        $this->actingAs($this->admin);

        $this->post(route('admin.usaha.setujui', $satu))->assertSessionHas('error');
        $this->post(route('admin.usaha.massal'), ['ids' => [$satu->id], 'aksi' => 'setujui'])->assertSessionHas('error');
        $this->post(route('admin.data.usaha.aktifkan', $dua))->assertSessionHas('error');
        $this->post(route('admin.data.usaha.unggulan', $this->usaha))->assertSessionHas('error');

        $this->assertSame('pending', $satu->fresh()->status_verifikasi);
        $this->assertSame('suspended', $dua->fresh()->status_verifikasi);
        $this->assertFalse($this->usaha->fresh()->is_featured);
    }

    public function test_alumni_terhapus_hilang_dari_antrean_dan_tidak_bisa_diputuskan(): void
    {
        $antre = $this->buatAlumni('pending', 'pending');
        $antre->update(['nama_lengkap' => 'Calon Terhapus']);
        $this->hapus($antre->user);

        $this->get(route('admin.alumni.index'))->assertOk()->assertDontSee('Calon Terhapus');
        $this->get(route('admin.alumni.index', ['pilih' => $antre->id]))->assertOk()->assertDontSee('Calon Terhapus');
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Calon Terhapus');
        $this->post(route('admin.alumni.setujui', $antre))->assertSessionHas('error');
        $this->post(route('admin.alumni.tolak', $antre), ['alasan_penolakan' => 'Data salah'])->assertSessionHas('error');
        $this->post(route('admin.alumni.massal'), ['ids' => [$antre->id], 'aksi' => 'setujui'])->assertSessionHas('success', '0 alumni disetujui.');
        $this->assertSame('pending', $antre->fresh()->status_verifikasi);
    }

    public function test_halaman_lama_tetap_terbuka_setelah_pelapor_pengulas_dan_pemilik_dihapus(): void
    {
        $warga = $this->buatMasyarakat('Warga Terhapus');
        $lain = $this->buatUsaha($this->buatAlumni(), 'approved', ['nama_usaha' => 'Usaha Lain']);
        foreach ([$this->usaha, $lain] as $b) {
            Review::create(['business_id' => $b->id, 'user_id' => $warga->id, 'nama_pengulas' => 'Warga Terhapus', 'rating' => 5, 'komentar' => 'Bagus sekali']);
            BusinessReport::create(['business_id' => $b->id, 'user_id' => $warga->id, 'alasan_laporan' => 'penipuan', 'status_laporan' => 'pending']);
        }
        $pesanan = Order::create([
            'order_number' => 'INV-20261223-0001', 'user_id' => $warga->id, 'business_id' => $this->usaha->id,
            'nama_pembeli' => 'Warga', 'no_wa_pembeli' => '6281', 'total_harga' => 1000, 'total_bayar' => 1000,
        ]);

        $this->hapus($warga);
        $this->hapus($this->pemilik->user);
        AuditLog::catat('laporan.tindak', null, 'Catatan lama');
        AuditLog::query()->latest('id')->first()->update(['user_id' => $warga->id]);

        foreach (['admin.dashboard', 'admin.laporan.index', 'admin.audit.index', 'admin.usaha.index', 'admin.alumni.index', 'admin.data.index'] as $rute) {
            $this->get(route($rute))->assertOk();
        }
        $this->get(route('admin.laporan.index'))->assertSee('oleh Warga Terhapus')->assertSee('Usaha Milik Terhapus');
        $this->get(route('admin.audit.index'))->assertSee('Warga Terhapus');
        $this->get($lain->url())->assertOk()->assertSee('Warga Terhapus');
        $this->assertSame('Warga Terhapus', $pesanan->fresh()->user->display_name);
        $this->assertSame('Usaha Milik Terhapus', $pesanan->fresh()->business->nama_usaha);
    }

    public function test_laporan_atas_usaha_terhapus_tidak_bisa_memicu_suspend(): void
    {
        $laporan = BusinessReport::create(['business_id' => $this->usaha->id, 'user_id' => $this->buatMasyarakat()->id, 'alasan_laporan' => 'penipuan', 'status_laporan' => 'pending']);
        $this->hapus($this->pemilik->user);

        foreach (['suspend_usaha', 'suspend_akun'] as $aksi) {
            $this->post(route('admin.laporan.tindak', $laporan), ['aksi' => $aksi, 'catatan_admin' => 'Terbukti'])->assertSessionHas('error');
        }
        $this->assertSame('pending', $laporan->fresh()->status_laporan);

        $this->post(route('admin.laporan.tindak', $laporan), ['aksi' => 'selesai', 'catatan_admin' => 'Sudah dihapus'])->assertSessionHas('success');
    }

    public function test_daftar_dengan_email_atau_nim_akun_terhapus_diarahkan_ke_admin(): void
    {
        Storage::fake('local');
        $this->hapus($this->pemilik->user);
        auth()->logout();
        $aktif = $this->buatAlumni();
        $isian = [
            'nama_lengkap' => 'Andi Prasetyo', 'no_wa' => '081234567890', 'password' => 'Rahasia@1', 'password_confirmation' => 'Rahasia@1',
            'program_studi' => 'S1|Informatika', 'tahun_masuk' => 2017, 'tahun_lulus' => 2021, 'setuju' => '1',
            'ijazah' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ];

        $this->post(route('register.alumni.store'), [...$isian, 'email' => $this->pemilik->user->email, 'nim' => $this->pemilik->nim])
            ->assertSessionHasErrors([
                'email' => 'Email ini milik akun yang sudah dihapus. Silakan hubungi admin DAK.',
                'nim' => 'NIM ini milik akun yang sudah dihapus. Silakan hubungi admin DAK.',
            ]);
        $this->post(route('register.masyarakat.store'), ['nama' => 'Andi', 'gender' => 'L', 'no_telp' => '081234567890', 'password' => 'Rahasia@1',
            'password_confirmation' => 'Rahasia@1', 'setuju' => '1', 'email' => strtoupper($this->pemilik->user->email)])
            ->assertSessionHasErrors(['email' => 'Email ini milik akun yang sudah dihapus. Silakan hubungi admin DAK.']);
        $this->post(route('register.alumni.store'), [...$isian, 'email' => $aktif->user->email, 'nim' => $aktif->nim])
            ->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.', 'nim' => 'NIM ini sudah terdaftar. Silakan masuk.']);
    }
}
