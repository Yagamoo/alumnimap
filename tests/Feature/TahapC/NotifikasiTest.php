<?php

namespace Tests\Feature\TahapC;

use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\PembatalanPesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\BuatData;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Product $produk;

    private User $penjual;

    private User $pembeli;

    private User $admin;

    private Order $pesanan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->buatAdmin();
        $usaha = $this->buatUsaha($this->buatAlumni());
        $this->penjual = $usaha->alumniProfile->user;
        $this->produk = $this->buatProduk($usaha, ['stock' => 5]);
        $this->pembeli = $this->buatMasyarakat();
        $this->pesanan = $this->buatPesanan($this->pembeli, $this->produk, ['status_pembayaran' => 'pending', 'batas_bayar_at' => now()->addDay()]);
        $this->pesanan->payment()->create(['midtrans_order_id' => 'MID-1', 'snap_token' => 't', 'gross_amount' => 20000]);
        Http::preventStrayRequests();
    }

    private function webhook(string $status = 'settlement', array $ubah = []): void
    {
        $d = ['transaction_status' => $status, 'transaction_id' => 'trx-1', 'order_id' => 'MID-1', 'gross_amount' => '20000.00', 'status_code' => '200', 'transaction_time' => '2026-12-23 10:00:00', ...$ubah];
        $d['signature_key'] = hash('sha512', $d['order_id'].$d['status_code'].$d['gross_amount'].'kunci-server-uji');
        $this->postJson('/midtrans/notifikasi', $d)->assertOk();
    }

    private function judul(User $user): array
    {
        return Notifikasi::where('user_id', $user->id)->orderBy('id')->pluck('judul')->all();
    }

    public function test_webhook_lunas_ganda_hanya_memberi_tahu_penjual_sekali(): void
    {
        $this->webhook('capture');
        $this->webhook('capture');
        $this->webhook('settlement');

        $this->assertSame(['Pesanan baru'], $this->judul($this->penjual));
        $this->assertSame([], $this->judul($this->admin));
    }

    public function test_setiap_perubahan_status_memberi_tahu_pembeli_dan_whatsapp(): void
    {
        config(['fonnte.token' => 'uji', 'app.url' => 'https://alumnimap.test']);
        Http::fake(['*' => Http::response(['status' => true])]);
        $this->webhook();
        $this->actingAs($this->penjual);
        foreach (['diproses', 'siap_diambil', 'selesai'] as $s) {
            $this->post(route('portal.pesanan.status', $this->pesanan), ['status' => $s]);
        }

        $this->assertCount(3, $this->judul($this->pembeli));
        // Aplikasi tes dipakai ulang antar permintaan, jadi callback afterResponse lama ikut terulang. Yang dihitung pesan berbeda.
        $this->assertCount(4, Http::recorded()->map(fn ($r) => $r[0]['target'].$r[0]['message'])->unique());
        Http::assertSent(fn ($r) => $r['target'] === $this->pesanan->no_wa_pembeli && str_contains($r['message'], "https://alumnimap.test/pesanan/{$this->pesanan->order_number}"));
    }

    public function test_pembatalan_masalah_dan_keputusan_memberi_tahu_pihak_yang_tepat(): void
    {
        $this->webhook();
        $this->actingAs($this->penjual)->post(route('portal.pesanan.ajukan-batal', $this->pesanan), ['alasan' => 'Stok rusak semua']);
        $this->assertSame(['Permintaan pembatalan'], $this->judul($this->admin));

        $this->actingAs($this->admin)->post(route('admin.pesanan.putuskan', $this->pesanan->masalah()->sole()), ['keputusan' => 'setuju', 'catatan' => 'Disetujui admin']);
        $this->assertSame(['Pesanan baru', 'Pembatalan disetujui'], $this->judul($this->penjual));
        $this->assertSame(['Pesanan dibatalkan'], $this->judul($this->pembeli));
        $this->assertSame(['Permintaan pembatalan', 'Pesanan perlu refund'], $this->judul($this->admin));

        $refund = $this->pesanan->masalahTerbuka()->sole();
        $this->post(route('admin.pesanan.putuskan', $refund), ['keputusan' => 'refund', 'tanggal_refund' => now()->toDateString(), 'catatan' => 'Transfer selesai']);
        $this->assertSame(['Pesanan dibatalkan', 'Dana dikembalikan'], $this->judul($this->pembeli));
    }

    public function test_batas_bayar_lewat_memberi_tahu_pembeli_tetapi_pembatalan_sendiri_tidak(): void
    {
        $lain = $this->buatPesanan($this->pembeli, $this->produk, ['status_pembayaran' => 'pending', 'batas_bayar_at' => now()->addDay()]);
        $this->actingAs($this->pembeli)->post(route('pesanan.batalkan', $lain))->assertSessionHas('success');
        $this->assertSame([], $this->judul($this->pembeli));

        PembatalanPesanan::batalkan($this->pesanan, 'expire');
        PembatalanPesanan::batalkan($this->pesanan, 'expire');
        $this->assertSame(['Pesanan dibatalkan'], $this->judul($this->pembeli));
    }

    public function test_kegagalan_notifikasi_tidak_menggagalkan_webhook(): void
    {
        Schema::drop('notifikasi');
        $this->webhook();

        $this->assertSame('settlement', $this->pesanan->fresh()->status_pembayaran);
    }

    public function test_whatsapp_mati_tidak_menggagalkan_webhook(): void
    {
        config(['fonnte.token' => 'uji']);
        Http::fake(['*' => Http::failedConnection()]);
        $this->webhook();

        $this->assertSame(['Pesanan baru'], $this->judul($this->penjual));
    }

    public function test_jumlah_belum_dibaca_dan_membuka_notifikasi(): void
    {
        $this->webhook();
        $n = Notifikasi::sole();
        $this->actingAs($this->pembeli)->get(route('notifikasi.buka', $n))->assertForbidden();

        $this->actingAs($this->penjual);
        $this->get(route('beranda'))->assertSee('data-notifikasi="1"', false);
        $this->get(route('portal.dashboard'))->assertSee('data-notifikasi="1"', false);
        $this->get(route('notifikasi.index'))->assertOk()->assertSee('Pesanan baru');
        $this->get(route('notifikasi.buka', $n))->assertRedirect(route('portal.pesanan.show', $this->pesanan));
        $this->get(route('beranda'))->assertSee('data-notifikasi="0"', false);

        $n->update(['dibaca_at' => null]);
        $this->post(route('notifikasi.baca-semua'));
        $this->assertNotNull($n->fresh()->dibaca_at);
        $this->actingAs($this->admin)->get(route('notifikasi.index'))->assertOk();
    }
}
