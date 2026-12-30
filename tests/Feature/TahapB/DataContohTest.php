<?php

namespace Tests\Feature\TahapB;

use App\Models\Business;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class DataContohTest extends TestCase
{
    use BuatData, RefreshDatabase;

    public function test_seeder_mengisi_bentuk_usaha_dan_syarat_pengajuan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Business::count());
        foreach (Business::all() as $usaha) {
            $this->assertSame([], $usaha->kurangUntukDiajukan(), $usaha->nama_usaha);
        }
    }

    public function test_migrasi_bentuk_usaha_hanya_mengisi_usaha_contoh_yang_kosong(): void
    {
        $this->seed(DatabaseSeeder::class);
        Business::where('nama_usaha', 'Kopi Ringroad Amikom')->update(['bentuk_usaha' => null]);
        Business::where('nama_usaha', 'PixelCraft Digital Labs')->update(['bentuk_usaha' => 'Firma']);
        $milikOrang = $this->buatUsaha($this->buatAlumni(), 'approved', ['nama_usaha' => 'Kopi Ringroad Amikom', 'bentuk_usaha' => null]);

        (require database_path('migrations/2026_12_23_100002_isi_bentuk_usaha_data_contoh.php'))->up();

        $this->assertSame('Mikro', Business::where('nama_usaha', 'Kopi Ringroad Amikom')->whereKeyNot($milikOrang->id)->sole()->bentuk_usaha);
        $this->assertSame('Firma', Business::where('nama_usaha', 'PixelCraft Digital Labs')->sole()->bentuk_usaha);
        $this->assertNull($milikOrang->fresh()->bentuk_usaha);
    }
}
