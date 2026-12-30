<?php

namespace Tests\Feature\TahapA;

use App\Models\Business;
use App\Models\Order;
use App\Models\Review;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

class UlasanDanDataTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const NOMOR = ['alumni_profiles' => 'no_wa', 'masyarakat' => 'no_telp', 'businesses' => 'kontak_bisnis', 'orders' => 'no_wa_pembeli'];

    public static function komentar(): array
    {
        return [
            'kata terlarang' => ['Pelayanannya goblok sekali', false],
            'huruf besar' => ['Pelayanannya GoBLoK sekali', false],
            'diapit tanda baca' => ['Penjualnya, (goblok)!', false],
            'bagian dari kata biasa' => ['Mereka juga menjual asuransi usaha', true],
            'komentar biasa' => ['Kopinya enak dan tempatnya nyaman', true],
        ];
    }

    #[DataProvider('komentar')]
    public function test_kata_terlarang_di_ulasan(string $komentar, bool $diterima): void
    {
        $usaha = $this->buatUsaha($this->buatAlumni());

        $respons = $this->actingAs($this->buatMasyarakat())
            ->post(route('usaha.ulasan', $usaha), ['rating' => 4, 'komentar' => $komentar]);

        $diterima
            ? $respons->assertSessionHasNoErrors()
            : $respons->assertSessionHasErrors(['komentar' => 'Komentar memuat kata yang tidak diperbolehkan.']);
        $this->assertSame($diterima ? 1 : 0, Review::count());
    }

    public function test_seeder_memakai_nomor_62_dan_bisa_dijalankan_lagi_di_hari_lain(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->travel(3)->days();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, Order::count());
        foreach (self::NOMOR as $tabel => $kolom) {
            $this->assertSame(0, DB::table($tabel)->where($kolom, 'not like', '62%')->count(), "{$tabel}.{$kolom}");
        }
    }

    public function test_migrasi_hanya_mengubah_nomor_berawalan_08(): void
    {
        $pemilik = $this->buatAlumni();
        $lokal = $this->buatUsaha($pemilik, 'approved', ['kontak_bisnis' => '081234567890']);
        $terhapus = $this->buatUsaha($pemilik, 'approved', ['kontak_bisnis' => '0899']);
        $terhapus->delete();
        $lain = $this->buatUsaha($pemilik, 'approved', ['kontak_bisnis' => '0274123456']);
        $sudah = $this->buatUsaha($pemilik, 'approved', ['kontak_bisnis' => '6281234567890']);
        $kosong = $this->buatUsaha($pemilik, 'approved', ['kontak_bisnis' => null]);

        (require database_path('migrations/2026_12_23_100001_ubah_nomor_whatsapp_ke_format_62.php'))->up();

        $nomor = fn (Business $b) => Business::withTrashed()->find($b->id)->kontak_bisnis;
        $this->assertSame('6281234567890', $nomor($lokal));
        $this->assertSame('62899', $nomor($terhapus));
        $this->assertSame('0274123456', $nomor($lain));
        $this->assertSame('6281234567890', $nomor($sudah));
        $this->assertNull($nomor($kosong));
    }

    public function test_aplikasi_memakai_waktu_jakarta(): void
    {
        $this->travelTo('2026-12-23 18:00:00 UTC');

        $this->assertSame('20261224 01:00', now()->format('Ymd H:i'));
    }
}
