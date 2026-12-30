<?php

namespace Tests\Feature\TahapB;

use App\Models\Business;
use App\Models\BusinessCategory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class PetaTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $kopi;

    protected function setUp(): void
    {
        parent::setUp();
        $pemilik = $this->buatAlumni();
        $this->kopi = $this->buatUsaha($pemilik, 'approved', ['nama_usaha' => 'Kopi Ringroad Amikom']);
        $this->kopi->products()->create(['nama_produk' => 'Biji Kopi Arabika Merapi', 'harga' => 85000, 'stock' => 5]);
        $this->kopi->products()->create(['nama_produk' => 'Arabika Gayo', 'harga' => 90000, 'stock' => 5]);
        $this->buatUsaha($pemilik, 'approved', ['nama_usaha' => 'Studio Lain']);
    }

    public function test_pencarian_produk_di_peta_menemukan_usaha_tepat_satu_kali(): void
    {
        $this->getJson(route('peta.data', ['q' => 'arabika']))
            ->assertJsonPath('total', 1)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->kopi->id);
    }

    public function test_pencarian_produk_di_direktori_menemukan_usaha_tepat_satu_kali(): void
    {
        $usaha = $this->get(route('direktori', ['q' => 'Arabika']))->assertOk()->viewData('usaha');

        $this->assertSame([$this->kopi->id], $usaha->pluck('id')->all());
    }

    public function test_pencarian_produk_tidak_membocorkan_usaha_yang_belum_disetujui(): void
    {
        $this->kopi->update(['status_verifikasi' => 'pending']);

        $this->getJson(route('peta.data', ['q' => 'Arabika']))->assertJsonPath('total', 0);
    }

    public function test_data_peta_memuat_nama_ikon_kategori(): void
    {
        $this->buatKategori()->update(['icon_marker' => 'coffee']);

        $this->getJson(route('peta.data', ['q' => 'Arabika']))->assertJsonPath('data.0.ikon', 'coffee');
        $this->assertStringContainsString('<svg', $this->get(route('peta'))->viewData('ikon')['coffee']);
    }

    public function test_ikon_tidak_dikenal_memakai_ikon_toko(): void
    {
        $this->buatKategori()->update(['icon_marker' => 'markers/it.png']);

        $this->getJson(route('peta.data', ['q' => 'Arabika']))->assertJsonPath('data.0.ikon', 'store');
    }

    public function test_seeder_dan_migrasi_mengisi_nama_ikon_yang_tersedia(): void
    {
        $this->seed(DatabaseSeeder::class);
        $seeder = BusinessCategory::pluck('icon_marker', 'slug')->all();
        BusinessCategory::query()->update(['icon_marker' => 'markers/lama.png']);

        (require database_path('migrations/2026_12_23_100003_isi_icon_marker_dengan_nama_ikon.php'))->up();

        $this->assertSame($seeder, BusinessCategory::pluck('icon_marker', 'slug')->all());
        $this->assertCount(6, array_unique($seeder));
        foreach (BusinessCategory::all() as $k) {
            $this->assertStringContainsString('<path', $k->ikonSvg(), $k->slug);
        }
    }
}
