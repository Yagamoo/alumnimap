<?php

namespace Tests\Feature\TahapA;

use App\Models\BusinessReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class StatusVerifikasiTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const ALASAN = ['alasan' => 'Melanggar ketentuan', 'alasan_penolakan' => 'Data tidak sesuai'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->buatAdmin();
        $this->actingAs($this->admin);
    }

    // ------------------------------------------------------------ Alumni

    public function test_alumni_pending_dapat_disetujui(): void
    {
        $profil = $this->buatAlumni('pending', 'pending');

        $this->post(route('admin.alumni.setujui', $profil))->assertSessionHas('success');

        $this->assertSame('approved', $profil->fresh()->status_verifikasi);
        $this->assertSame('active', $profil->user->fresh()->status_akun);
    }

    public function test_alumni_yang_sudah_diputuskan_tidak_bisa_diputuskan_lagi(): void
    {
        $ditolak = $this->buatAlumni('rejected', 'pending');
        $disetujui = $this->buatAlumni('approved');

        $this->post(route('admin.alumni.setujui', $ditolak))->assertSessionHas('error');
        $this->post(route('admin.alumni.tolak', $disetujui), self::ALASAN)->assertSessionHas('error');

        $this->assertSame('rejected', $ditolak->fresh()->status_verifikasi);
        $this->assertSame('approved', $disetujui->fresh()->status_verifikasi);
    }

    public function test_menyetujui_alumni_suspended_tidak_mengaktifkan_akun(): void
    {
        $satu = $this->buatAlumni('pending', 'suspended');
        $dua = $this->buatAlumni('pending', 'suspended');

        $this->post(route('admin.alumni.setujui', $satu));
        $this->post(route('admin.alumni.massal'), ['ids' => [$dua->id], 'aksi' => 'setujui']);

        foreach ([$satu, $dua] as $p) {
            $this->assertSame('approved', $p->fresh()->status_verifikasi);
            $this->assertSame('suspended', $p->user->fresh()->status_akun);
        }
    }

    // ------------------------------------------------------------ Usaha

    public function test_hanya_usaha_pending_yang_bisa_disetujui_atau_ditolak(): void
    {
        $pemilik = $this->buatAlumni();
        foreach (['draft', 'approved', 'rejected', 'suspended'] as $status) {
            $usaha = $this->buatUsaha($pemilik, $status);

            $this->post(route('admin.usaha.setujui', $usaha))->assertSessionHas('error');
            $this->post(route('admin.usaha.tolak', $usaha), self::ALASAN)->assertSessionHas('error');

            $this->assertSame($status, $usaha->fresh()->status_verifikasi);
        }
    }

    public function test_usaha_pending_dapat_disetujui(): void
    {
        $usaha = $this->buatUsaha($this->buatAlumni(), 'pending');

        $this->post(route('admin.usaha.setujui', $usaha))->assertSessionHas('success');

        $this->assertSame('approved', $usaha->fresh()->status_verifikasi);
    }

    public function test_usaha_milik_akun_suspended_tidak_bisa_disetujui(): void
    {
        $usaha = $this->buatUsaha($this->buatAlumni('approved', 'suspended'), 'pending');

        $this->post(route('admin.usaha.setujui', $usaha))->assertSessionHas('error');

        $this->assertSame('pending', $usaha->fresh()->status_verifikasi);
    }

    public function test_persetujuan_massal_melewati_usaha_milik_akun_suspended(): void
    {
        $boleh = $this->buatUsaha($this->buatAlumni(), 'pending');
        $tidak = $this->buatUsaha($this->buatAlumni('approved', 'suspended'), 'pending');

        $this->post(route('admin.usaha.massal'), ['ids' => [$boleh->id, $tidak->id], 'aksi' => 'setujui'])
            ->assertSessionHas('success', '1 usaha disetujui. 1 usaha dilewati karena akun pemiliknya disuspend atau sudah dihapus.');

        $this->assertSame('approved', $boleh->fresh()->status_verifikasi);
        $this->assertSame('pending', $tidak->fresh()->status_verifikasi);
    }

    // ------------------------------------------------------------ Suspend & aktifkan

    public function test_hanya_usaha_approved_yang_bisa_disuspend(): void
    {
        $pemilik = $this->buatAlumni();
        foreach (['draft', 'pending', 'rejected'] as $status) {
            $usaha = $this->buatUsaha($pemilik, $status);
            $this->post(route('admin.data.usaha.suspend', $usaha), self::ALASAN)->assertSessionHas('error');
            $this->assertSame($status, $usaha->fresh()->status_verifikasi);
        }

        $aktif = $this->buatUsaha($pemilik);
        $this->post(route('admin.data.usaha.suspend', $aktif), self::ALASAN)->assertSessionHas('success');
        $this->assertSame('suspended', $aktif->fresh()->status_verifikasi);
    }

    public function test_hanya_usaha_suspended_yang_bisa_diaktifkan(): void
    {
        $pemilik = $this->buatAlumni();
        foreach (['draft', 'pending', 'rejected'] as $status) {
            $usaha = $this->buatUsaha($pemilik, $status);
            $this->post(route('admin.data.usaha.aktifkan', $usaha))->assertSessionHas('error');
            $this->assertSame($status, $usaha->fresh()->status_verifikasi);
        }

        $suspended = $this->buatUsaha($pemilik, 'suspended');
        $this->post(route('admin.data.usaha.aktifkan', $suspended))->assertSessionHas('success');
        $this->assertSame('approved', $suspended->fresh()->status_verifikasi);
    }

    public function test_usaha_tidak_bisa_diaktifkan_selama_akun_pemilik_disuspend(): void
    {
        $usaha = $this->buatUsaha($this->buatAlumni('approved', 'suspended'), 'suspended');

        $this->post(route('admin.data.usaha.aktifkan', $usaha))->assertSessionHas('error');

        $this->assertSame('suspended', $usaha->fresh()->status_verifikasi);
    }

    public function test_suspend_lewat_laporan_hanya_untuk_usaha_approved(): void
    {
        $pemilik = $this->buatAlumni();
        $pelapor = $this->buatMasyarakat();
        foreach (['draft' => 'draft', 'pending' => 'pending', 'approved' => 'suspended'] as $awal => $akhir) {
            $usaha = $this->buatUsaha($pemilik, $awal);
            $laporan = BusinessReport::create([
                'business_id' => $usaha->id, 'user_id' => $pelapor->id, 'alasan_laporan' => 'penipuan', 'status_laporan' => 'pending',
            ]);

            $this->post(route('admin.laporan.tindak', $laporan), ['aksi' => 'suspend_usaha', 'catatan_admin' => 'Terbukti melanggar']);

            $this->assertSame($akhir, $usaha->fresh()->status_verifikasi);
            $this->assertSame($awal === 'approved' ? 'resolved' : 'pending', $laporan->fresh()->status_laporan);
        }
    }
}
