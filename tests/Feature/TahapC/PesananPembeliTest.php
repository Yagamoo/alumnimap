<?php

namespace Tests\Feature\TahapC;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\PembatalanPesanan;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class PesananPembeliTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Product $produk;

    private User $pembeli;

    private Order $pesanan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 10:00:00');
        $this->produk = $this->buatProduk($this->buatUsaha($this->buatAlumni()), ['stock' => 9]);
        $this->pembeli = $this->buatMasyarakat();
        $this->pesanan = $this->buatPesanan($this->pembeli, $this->produk, ['status_pembayaran' => 'pending', 'batas_bayar_at' => now()->addDay()]);
        $this->actingAs($this->pembeli);
    }

    private function assertBatal(string $status): void
    {
        $o = $this->pesanan->fresh();
        $this->assertSame([$status, 'dibatalkan', 10], [$o->status_pembayaran, $o->status_pesanan, $this->produk->fresh()->stock]);
        $this->assertNotNull($o->dibatalkan_at);
    }

    public function test_detail_hanya_untuk_pembelinya(): void
    {
        $this->get(route('pesanan.show', $this->pesanan))->assertOk()
            ->assertSee($this->pesanan->order_number)->assertSee('Kopi Susu')->assertSee('Rp 20.000')->assertSee('Ambil di tempat')
            ->assertSee('24 Des 2026 10:00')->assertSee('Menunggu pembayaran')->assertSee('Pembayaran segera tersedia');

        $penjual = $this->produk->business->alumniProfile->user;
        foreach ([$this->buatMasyarakat('Orang Lain'), $penjual, $this->buatAdmin()] as $user) {
            $this->actingAs($user)->get(route('pesanan.show', $this->pesanan))->assertForbidden();
            $this->post(route('pesanan.batalkan', $this->pesanan))->assertForbidden();
        }
        auth()->logout();
        $this->get(route('pesanan.show', $this->pesanan))->assertRedirect(route('login'));
        $this->assertSame('pending', $this->pesanan->fresh()->status_pembayaran);
    }

    public function test_pembeli_membatalkan_dan_stok_kembali_tepat_sekali(): void
    {
        $this->post(route('pesanan.batalkan', $this->pesanan))->assertSessionHas('success');
        $this->assertBatal('cancel');

        $this->post(route('pesanan.batalkan', $this->pesanan))->assertSessionHas('error');
        $this->travel(2)->days();
        $this->artisan('pesanan:kedaluwarsa')->assertSuccessful();
        $this->assertBatal('cancel');
    }

    public function test_pesanan_yang_sudah_lunas_tidak_bisa_dibatalkan(): void
    {
        $this->pesanan->update(['status_pembayaran' => 'settlement']);

        $this->post(route('pesanan.batalkan', $this->pesanan))->assertSessionHas('error');
        $this->travel(2)->days();
        $this->artisan('pesanan:kedaluwarsa');

        $this->assertSame(['settlement', 'baru', 9], [$this->pesanan->fresh()->status_pembayaran, $this->pesanan->fresh()->status_pesanan, $this->produk->fresh()->stock]);
    }

    public function test_command_hanya_mengakhiri_pesanan_yang_lewat_batas_dan_tepat_sekali(): void
    {
        $this->travelTo('2026-12-24 09:59:59');
        $this->artisan('pesanan:kedaluwarsa');
        $this->assertSame('pending', $this->pesanan->fresh()->status_pembayaran);

        $this->travelTo('2026-12-24 10:00:01');
        $this->artisan('pesanan:kedaluwarsa')->expectsOutputToContain('1 pesanan');
        $this->artisan('pesanan:kedaluwarsa')->expectsOutputToContain('0 pesanan');
        $this->assertBatal('expire');
    }

    public function test_membuka_pesanan_lewat_batas_langsung_mengakhirinya(): void
    {
        $this->travel(25)->hours();

        $this->get(route('pesanan.show', $this->pesanan))->assertOk()->assertSee('Kedaluwarsa')->assertDontSee('Batalkan Pesanan');
        $this->get(route('pesanan.show', $this->pesanan));
        $this->assertBatal('expire');
    }

    public function test_membatalkan_pesanan_lewat_batas_dicatat_sebagai_expire(): void
    {
        $this->travel(25)->hours();

        $this->post(route('pesanan.batalkan', $this->pesanan))->assertSessionHas('error');
        $this->assertBatal('expire');
    }

    public function test_stok_kembali_walau_produknya_sudah_dihapus(): void
    {
        $this->produk->delete();

        $this->assertTrue(PembatalanPesanan::batalkan($this->pesanan, 'deny'));
        $this->assertFalse(PembatalanPesanan::batalkan($this->pesanan, 'expire'));
        $this->assertSame(10, Product::withTrashed()->find($this->produk->id)->stock);
        $this->get(route('pesanan.show', $this->pesanan))->assertOk()->assertSee('Kopi Susu');
    }

    public function test_command_terjadwal(): void
    {
        $perintah = collect(app(Schedule::class)->events())->map->command->implode(' ');

        $this->assertStringContainsString('pesanan:kedaluwarsa', $perintah);
    }
}
