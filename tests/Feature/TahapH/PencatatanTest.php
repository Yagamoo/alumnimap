<?php

namespace Tests\Feature\TahapH;

use App\Models\Business;
use App\Models\BusinessAnalytic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class PencatatanTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usaha = $this->buatUsaha($this->buatAlumni());
    }

    private function klik(string $jenis, ?Business $usaha = null, ?User $oleh = null)
    {
        return ($oleh ? $this->actingAs($oleh) : $this)->postJson(route('usaha.interaksi', $usaha ?? $this->usaha), ['jenis' => $jenis]);
    }

    private function jumlah(string $jenis): int
    {
        return BusinessAnalytic::where('jenis_interaksi', $jenis)->count();
    }

    public function test_klik_berulang_dihitung_sekali_per_sesi_per_usaha_per_jenis(): void
    {
        $lain = $this->buatUsaha($this->buatAlumni());
        foreach (range(1, 3) as $_) {
            $this->klik('click_route')->assertNoContent();
            $this->klik('click_contact')->assertNoContent();
        }
        $this->assertSame([1, 1], [$this->jumlah('click_route'), $this->jumlah('click_contact')]);

        $this->klik('click_route', $lain);
        $this->assertSame(2, $this->jumlah('click_route'));

        $this->flushSession();
        $this->klik('click_route');
        $this->assertSame(3, $this->jumlah('click_route'));
    }

    public function test_kunjungan_dan_klik_tidak_saling_menghapus_tanda(): void
    {
        foreach (range(1, 2) as $_) {
            $this->get($this->usaha->url())->assertOk();
            $this->klik('click_route');
        }
        $this->assertSame([1, 1], [$this->jumlah('view_profile'), $this->jumlah('click_route')]);
    }

    public function test_pemilik_dan_admin_tidak_dihitung(): void
    {
        foreach ([$this->usaha->alumniProfile->user, $this->buatAdmin()] as $user) {
            $this->klik('click_route', null, $user)->assertNoContent();
            $this->klik('click_contact', null, $user)->assertNoContent();
            $this->get($this->usaha->url())->assertOk();
        }
        $this->assertSame(0, BusinessAnalytic::count());
    }

    public function test_usaha_yang_tidak_tampil_untuk_publik_tidak_dihitung(): void
    {
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $this->klik('click_route')->assertNoContent();
        $this->assertSame(0, BusinessAnalytic::count());
    }

    public function test_jenis_lain_ditolak(): void
    {
        $this->klik('view_profile')->assertUnprocessable();
        $this->assertSame(0, BusinessAnalytic::count());
    }

    public function test_permintaan_ke_61_dalam_semenit_ditolak(): void
    {
        foreach (range(1, 60) as $_) {
            $this->klik('click_route')->assertNoContent();
        }
        $this->klik('click_route')->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->klik('click_route')->assertNoContent();
    }

    public function test_banyak_klik_tidak_menghabiskan_jatah_mengirim_ulasan(): void
    {
        $user = $this->buatMasyarakat();
        foreach (range(1, 10) as $_) {
            $this->klik('click_route', null, $user);
        }
        $this->actingAs($user)->post(route('usaha.ulasan', $this->usaha), ['rating' => 5])->assertRedirect();
        $this->assertDatabaseCount('reviews', 1);
    }
}
