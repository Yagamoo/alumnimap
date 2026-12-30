<?php

namespace Tests\Feature\TahapL;

use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use ReflectionProperty;
use Tests\BuatData;
use Tests\TestCase;

/** Pesanan lewat kurir (SRS 4.3.3). Midtrans dan Fonnte memakai jawaban tiruan. */
class PesananKurirTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const ALAMAT = 'Jl. Melati No. 5 #B, RT 02 & RW 03, Sleman';

    private Order $pesanan;

    private User $pembeli;

    private User $penjual;

    /** @var string[] pesan yang diterima Fonnte tiruan */
    private array $terkirim = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 10:00:00');
        config(['fonnte.token' => 'uji', 'app.url' => 'https://alumnimap.test']);
        $pemilik = $this->buatAlumni();
        $pemilik->update(['no_wa' => '6281111111111']);
        $this->penjual = $pemilik->user;
        $this->pembeli = $this->buatMasyarakat();
        $produk = $this->buatProduk($this->buatUsaha($pemilik, 'approved', ['kontak_bisnis' => '6281222222222']));
        $this->pesanan = $this->buatPesanan($this->pembeli, $produk, [
            'status_pembayaran' => 'pending', 'batas_bayar_at' => now()->addDay(), 'metode_penyerahan' => 'kurir',
            'alamat_pengiriman' => self::ALAMAT, 'catatan_pembeli' => 'Titip ke satpam', 'total_harga' => 50000, 'total_bayar' => 45000,
        ]);
        $this->pesanan->items()->create(['product_id' => $this->buatProduk($produk->business)->id, 'nama_produk' => 'Roti Bakar', 'jumlah' => 2, 'harga_satuan' => 15000, 'subtotal' => 30000]);
        $this->pesanan->payment()->create(['midtrans_order_id' => 'uji-kurir-1', 'snap_token' => 'token-1', 'gross_amount' => 45000, 'transaction_status' => 'pending']);

        Http::preventStrayRequests();
        Http::fake(function (Request $r) {
            if ($r->url() === config('fonnte.url')) {
                $this->terkirim[] = [$r['target'], $r['message']];

                return Http::response(['status' => true]);
            }

            return Http::response($this->isi('settlement'));
        });
    }

    private function isi(string $status, int $nominal = 45000): array
    {
        $d = ['transaction_status' => $status, 'transaction_id' => 'trx-1', 'order_id' => 'uji-kurir-1', 'gross_amount' => "{$nominal}.00",
            'status_code' => $status === 'pending' ? '201' : '200', 'payment_type' => 'qris', 'fraud_status' => 'accept', 'transaction_time' => '2026-12-29 10:05:00'];

        return ['signature_key' => hash('sha512', $d['order_id'].$d['status_code'].$d['gross_amount'].'kunci-server-uji'), ...$d];
    }

    private function webhook(string $status = 'settlement', int $nominal = 45000): void
    {
        $this->postJson('/midtrans/notifikasi', $this->isi($status, $nominal))->assertOk();
        $this->akhiriPermintaan();
    }

    /**
     * Pada server sungguhan tiap permintaan memakai objek aplikasi baru. Di tes objeknya sama, jadi pengiriman setelah
     * jawaban (afterResponse) dari permintaan sebelumnya akan dijalankan ulang jika tidak dikosongkan.
     */
    private function akhiriPermintaan(): void
    {
        (new ReflectionProperty(Application::class, 'terminatingCallbacks'))->setValue($this->app, []);
    }

    private function cekStatus(): void
    {
        $this->actingAs($this->pembeli)->post(route('pesanan.cek-status', $this->pesanan));
        $this->akhiriPermintaan();
    }

    public function test_penjual_menerima_ringkasan_tanpa_alamat_saat_lunas(): void
    {
        $this->webhook();

        $n = Notifikasi::where('user_id', $this->penjual->id)->sole();
        $this->assertCount(1, $this->terkirim);
        [$nomor, $wa] = $this->terkirim[0];
        $this->assertSame('6281111111111', $nomor);
        foreach ([$n->pesan, $wa] as $pesan) {
            foreach ([$this->pesanan->order_number, '1 x Kopi Susu', '2 x Roti Bakar', 'Rp 45.000', 'ongkir', 'Hubungi pembeli'] as $isi) {
                $this->assertStringContainsString($isi, $pesan);
            }
            foreach (['Melati', 'RT 02', 'Sleman', 'satpam', '85612345678', 'Budi'] as $rahasia) {
                $this->assertStringNotContainsString($rahasia, $pesan);
            }
        }
        $this->assertStringEndsWith('https://alumnimap.test/portal/pesanan/'.$this->pesanan->order_number, $wa);
        $this->actingAs($this->penjual)->get(route('notifikasi.buka', $n))->assertRedirect(route('portal.pesanan.show', $this->pesanan));
        $this->get(route('portal.pesanan.show', $this->pesanan))->assertOk()->assertSee('Jl. Melati No. 5');
    }

    public function test_barang_banyak_dan_nama_panjang_tidak_memotong_permintaan_ongkir(): void
    {
        foreach (range(1, 12) as $i) {
            $this->pesanan->items()->create(['product_id' => $this->pesanan->items[0]->product_id, 'nama_produk' => str_repeat("Barang{$i} ", 16), 'jumlah' => 1000000, 'harga_satuan' => 1, 'subtotal' => 1]);
        }
        $this->webhook();
        $pesan = Notifikasi::where('user_id', $this->penjual->id)->value('pesan');
        $this->assertLessThan(500, mb_strlen($pesan));
        $this->assertStringContainsString('dan 9 barang lain', $pesan);
        $this->assertStringContainsString('Rp 45.000', $pesan);
        $this->assertStringEndsWith('Alamatnya ada di halaman pesanan.', $pesan);
    }

    public function test_webhook_dan_cek_status_hanya_mengirim_satu_pesan(): void
    {
        $this->webhook();
        $this->cekStatus();
        $this->webhook();
        $this->cekStatus();
        $this->assertCount(1, $this->terkirim);
        $this->assertSame(1, Notifikasi::where('user_id', $this->penjual->id)->count());
    }

    public function test_cek_status_lebih_dulu_juga_hanya_satu(): void
    {
        $this->cekStatus();
        $this->webhook();
        $this->assertSame('settlement', $this->pesanan->fresh()->status_pembayaran);
        $this->assertCount(1, $this->terkirim);
    }

    public function test_belum_lunas_tidak_mengirim_apa_pun_ke_penjual(): void
    {
        $this->webhook('pending');
        $this->webhook('settlement', 44000); // nominal salah: hanya admin yang diberi tahu
        $this->assertSame('pending', $this->pesanan->fresh()->status_pembayaran);
        $this->assertSame([], $this->terkirim);
        $this->assertSame(0, Notifikasi::where('user_id', $this->penjual->id)->count());
    }

    public function test_ambil_di_tempat_tidak_meminta_ongkir(): void
    {
        $this->pesanan->update(['metode_penyerahan' => 'pickup', 'alamat_pengiriman' => null]);
        $this->webhook();
        $this->assertCount(1, $this->terkirim);
        $this->assertStringNotContainsStringIgnoringCase('ongkir', $this->terkirim[0][1]);
        $this->actingAs($this->pembeli)->get(route('pesanan.show', $this->pesanan))->assertDontSee('Chat Penjual untuk Ongkir')->assertSee('Hubungi Penjual');
    }

    public function test_tombol_ongkir_pembeli_berisi_pesan_yang_utuh(): void
    {
        $barang = "Kopi & Teh #1 \"Promo\" 'hemat' 100% + 😀\nbaris dua";
        $alamat = "Jl. Melati & Mawar #5\nRT 02 \"pojok\" 😀";
        $this->pesanan->items()->first()->update(['nama_produk' => $barang]);
        $this->pesanan->update(['alamat_pengiriman' => $alamat]);
        $this->actingAs($this->pembeli);
        $this->get(route('pesanan.show', $this->pesanan))->assertOk()->assertDontSee('Chat Penjual untuk Ongkir');

        $this->webhook();
        $html = $this->get(route('pesanan.show', $this->pesanan))->assertOk()->assertSee('Chat Penjual untuk Ongkir')->getContent();
        $this->assertSame(1, preg_match('~<a href="(https://wa\.me/[^"]*)"[^>]*data-ongkir~', $html, $m));
        $url = html_entity_decode($m[1], ENT_QUOTES);
        $this->assertStringStartsWith('https://wa.me/6281222222222?text=', $url); // kontak bisnis, bukan nomor pribadi
        $this->assertStringNotContainsString('81111111111', $html);
        $this->assertMatchesRegularExpression('/^[\x21-\x7E]+$/', $url);
        $this->assertNull(parse_url($url, PHP_URL_FRAGMENT));
        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        $this->assertSame(['text'], array_keys($q));
        foreach ([$this->pesanan->order_number, "- 1 x {$barang}", '- 2 x Roti Bakar', 'Rp 45.000', $alamat, 'ongkir'] as $isi) {
            $this->assertStringContainsString($isi, $q['text']);
        }
        $this->assertStringNotContainsString('window.open', $html);
    }

    public function test_tombol_ongkir_hilang_saat_tidak_diperlukan_lagi(): void
    {
        $this->webhook();
        $this->actingAs($this->pembeli);
        $tampil = fn () => str_contains($this->get(route('pesanan.show', $this->pesanan))->assertOk()->getContent(), 'data-ongkir');
        foreach (['baru' => true, 'diproses' => true, 'dikirim' => false, 'selesai' => false, 'dibatalkan' => false] as $status => $harapan) {
            $this->pesanan->update(['status_pesanan' => $status]);
            $this->assertSame($harapan, $tampil(), $status);
        }
        $this->pesanan->update(['status_pesanan' => 'baru']);
        $this->pesanan->business->update(['kontak_bisnis' => null]);
        $this->assertFalse($tampil());
    }
}
