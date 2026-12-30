<?php

namespace Tests\Feature\TahapL;

use App\Models\Order;
use App\Support\AlurPesanan;
use App\Support\SaldoUsaha;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\BuatData;
use Tests\TestCase;

/** Pesanan selesai harus punya tanggal selesai, karena masa tunggu pencairan dihitung dari sana. */
class PesananSelesaiTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private function pesananLunas(string $metode, array $ubah = []): Order
    {
        $produk = $this->buatProduk($this->buatUsaha($this->buatAlumni()));

        return $this->buatPesanan($this->buatMasyarakat(), $produk, ['status_pembayaran' => 'settlement', 'status_pesanan' => 'baru', 'metode_penyerahan' => $metode, ...$ubah]);
    }

    public function test_setiap_jalur_menuju_selesai_mengisi_tanggal_selesai(): void
    {
        Http::fake();
        $this->freezeSecond();

        foreach (['pickup', 'kurir'] as $metode) {
            foreach (['penjual', 'admin'] as $pelaku) {
                $o = $this->pesananLunas($metode);
                if ($pelaku === 'admin') {
                    $o->business->update(['status_verifikasi' => 'suspended']);
                    $this->actingAs($this->buatAdmin());
                } else {
                    $this->actingAs($o->business->alumniProfile->user);
                }
                while ($status = AlurPesanan::berikutnya($o->refresh())) {
                    $this->post(route($pelaku === 'admin' ? 'admin.pesanan.status' : 'portal.pesanan.status', $o), ['status' => $status])->assertSessionHasNoErrors();
                    $this->assertSame($status, $o->fresh()->status_pesanan, "$pelaku $metode");
                }
                $this->assertSame('selesai', $o->status_pesanan);
                $this->assertTrue(now()->equalTo($o->selesai_at), "$pelaku $metode");
            }
        }
    }

    public function test_pesanan_contoh_dari_seeder_punya_tanggal_selesai(): void
    {
        $this->seed(DatabaseSeeder::class);
        $o = Order::where('order_number', 'INV-20261207-0001')->sole();

        $this->assertTrue($o->selesai_at->greaterThan($o->created_at));
        $this->assertSame(0, Order::where('status_pesanan', 'selesai')->whereNull('selesai_at')->count());
        $this->assertCount(0, SaldoUsaha::pesananTanpaTanggal());
    }

    public function test_rincian_pesanan_tanpa_tanggal_tampil_untuk_admin(): void
    {
        $o = $this->pesananLunas('pickup', ['status_pesanan' => 'selesai', 'total_bayar' => 117000]);
        $lain = $this->pesananLunas('pickup', ['status_pesanan' => 'selesai', 'selesai_at' => now()->subDays(5)]);

        $this->actingAs($this->buatAdmin())->get(route('admin.pencairan.index'))->assertOk()
            ->assertSee('Lihat rinciannya')->assertSee($o->order_number)->assertSee($o->business->nama_usaha)->assertSee('Rp 117.000')
            ->assertSee('Tanpa tanggal selesai, masa tunggu itu tidak bisa dihitung.')->assertDontSee($lain->order_number);
    }
}
