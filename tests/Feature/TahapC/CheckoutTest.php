<?php

namespace Tests\Feature\TahapC;

use App\Models\Business;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    private Product $produk;

    private User $pembeli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 10:00:00');
        $this->usaha = $this->buatUsaha($this->buatAlumni());
        $this->produk = $this->buatProduk($this->usaha, ['harga' => 33333]);
        $this->pembeli = $this->buatMasyarakat();
        $this->actingAs($this->pembeli);
        $this->isiKeranjang($this->produk, 3); // 99.999
    }

    private function isiKeranjang(Product $produk, int $jumlah, ?User $user = null): void
    {
        CartItem::updateOrCreate(['user_id' => ($user ?? $this->pembeli)->id, 'product_id' => $produk->id], ['jumlah' => $jumlah]);
    }

    /** Buka halaman checkout (opsional dengan voucher) dan ambil isian tersembunyinya. */
    private function buka(string $kode = ''): array
    {
        $hal = $this->followingRedirects()->post(route('checkout.hitung'), ['kode_promo' => $kode])->assertOk();

        return [...$hal->viewData('ringkasan'), 'kunci' => $hal->viewData('kunci')];
    }

    private function pesan(array $ubah = [], ?array $hal = null)
    {
        $hal ??= $this->buka($ubah['kode_promo'] ?? '');

        return $this->from(route('checkout'))->post(route('checkout.store'), [
            'nama_pembeli' => "Siti Nur'aini, S.Kom.", 'no_wa_pembeli' => '0812-3456-7890', 'metode_penyerahan' => 'pickup',
            'sidik' => $hal['sidik'], 'kunci' => $hal['kunci'], ...$ubah,
        ]);
    }

    // ------------------------------------------------------------ Pesanan

    public function test_pesanan_dibuat_stok_berkurang_dan_keranjang_kosong(): void
    {
        $this->pesan(['metode_penyerahan' => 'kurir', 'alamat_pengiriman' => 'Jl. Mawar No. 1, Sleman', 'catatan_pembeli' => 'Tanpa gula'])
            ->assertSessionHasNoErrors()->assertRedirect(route('pesanan.show', Order::sole()));

        $o = Order::sole();
        $this->assertSame('INV-20261223-0001', $o->order_number);
        $this->assertSame([99999, 0, 99999], [(int) $o->total_harga, (int) $o->diskon_nominal, (int) $o->total_bayar]);
        $this->assertSame(['pending', 'baru', 'kurir', 'Jl. Mawar No. 1, Sleman', 'Tanpa gula', '6281234567890'],
            [$o->status_pembayaran, $o->status_pesanan, $o->metode_penyerahan, $o->alamat_pengiriman, $o->catatan_pembeli, $o->no_wa_pembeli]);
        $this->assertSame('2026-12-24 10:00:00', $o->batas_bayar_at->toDateTimeString());
        $item = $o->items()->sole();
        $this->assertSame(['Kopi Susu', 3, 33333, 99999], [$item->nama_produk, $item->jumlah, (int) $item->harga_satuan, (int) $item->subtotal]);
        $this->assertSame(7, $this->produk->fresh()->stock);
        $this->assertSame(0, CartItem::count());
    }

    public function test_harga_dan_total_dari_browser_diabaikan(): void
    {
        $this->pesan(['total_bayar' => 1, 'total_harga' => 1, 'diskon_nominal' => 99998, 'harga' => 1, 'user_id' => 999, 'status_pembayaran' => 'settlement']);

        $o = Order::sole();
        $this->assertSame([99999, 'pending', $this->pembeli->id], [(int) $o->total_bayar, $o->status_pembayaran, $o->user_id]);
    }

    public function test_perubahan_total_meminta_konfirmasi_ulang(): void
    {
        $hal = $this->buka();
        $this->produk->update(['harga' => 40000]);

        $this->pesan([], $hal)->assertRedirect(route('checkout'))->assertSessionHas('berubah');
        $this->assertSame(0, Order::count());
        $this->assertSame(10, $this->produk->fresh()->stock);

        $baru = $this->get(route('checkout'))->assertSee('Rp 120.000')->assertSee('Siti Nur&#039;aini', false);
        $this->pesan([], [...$baru->viewData('ringkasan'), 'kunci' => $baru->viewData('kunci')])->assertSessionHasNoErrors();
        $this->assertSame(120000, (int) Order::sole()->total_bayar);
    }

    public function test_isi_keranjang_yang_berubah_di_tab_lain_meminta_konfirmasi_ulang(): void
    {
        $hal = $this->buka();
        $this->isiKeranjang($this->produk, 4);

        $this->pesan([], $hal)->assertSessionHas('berubah');
        $this->assertSame(0, Order::count());
    }

    public function test_voucher_yang_baru_diketik_tanpa_diterapkan_meminta_konfirmasi_total(): void
    {
        $this->buatVoucher($this->usaha, ['kode_promo' => 'HEMAT']);

        $this->pesan(['kode_promo' => 'hemat'], $this->buka())->assertSessionHas('berubah');
        $this->assertSame(0, Order::count());
        $this->get(route('checkout'))->assertSee('Rp 90.000');
    }

    public function test_menekan_tombol_dua_kali_hanya_membuat_satu_pesanan(): void
    {
        $hal = $this->buka();
        $this->pesan([], $hal);
        $this->pesan([], $hal)->assertRedirect(route('pesanan.show', Order::sole()));

        // Kunci yang sama tetap menunjuk pesanan lama walau keranjang sudah diisi lagi.
        $this->isiKeranjang($this->produk, 3);
        $this->pesan([], $hal)->assertRedirect(route('pesanan.show', Order::sole()));
        $this->assertSame(7, $this->produk->fresh()->stock);
        $this->assertSame(1, CartItem::count());
    }

    public function test_stok_yang_habis_setelah_halaman_dibuka_ditolak(): void
    {
        $hal = $this->buka();
        $this->produk->update(['stock' => 2]);

        $this->pesan([], $hal)->assertRedirect(route('keranjang.index'))->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(2, $this->produk->fresh()->stock);
    }

    public function test_checkout_dengan_keranjang_kosong_ditolak(): void
    {
        $hal = $this->buka();
        CartItem::query()->delete();

        $this->get(route('checkout'))->assertRedirect(route('keranjang.index'));
        $this->pesan([], $hal)->assertRedirect(route('keranjang.index'));
        $this->assertSame(0, Order::count());
    }

    public function test_nomor_invoice_berurutan_per_hari(): void
    {
        $this->pesan();
        $this->isiKeranjang($this->produk, 1);
        $this->pesan();
        $this->travelTo('2026-12-24 00:01:00');
        $this->isiKeranjang($this->produk, 1);
        $this->pesan();

        $this->assertSame(['INV-20261223-0001', 'INV-20261223-0002', 'INV-20261224-0001'], Order::orderBy('id')->pluck('order_number')->all());
    }

    // ------------------------------------------------------------ Validasi

    public function test_isian_yang_tidak_sah_ditolak(): void
    {
        $kurir = ['metode_penyerahan' => 'kurir'];
        foreach ([
            ['nama_pembeli', ['nama_pembeli' => '']], ['nama_pembeli', ['nama_pembeli' => 'Siti123']], ['nama_pembeli', ['nama_pembeli' => str_repeat('a', 101)]],
            ['no_wa_pembeli', ['no_wa_pembeli' => '']], ['no_wa_pembeli', ['no_wa_pembeli' => '0812']], ['no_wa_pembeli', ['no_wa_pembeli' => '081234567890123456']],
            ['metode_penyerahan', ['metode_penyerahan' => 'drone']], ['metode_penyerahan', ['metode_penyerahan' => '']],
            ['alamat_pengiriman', [...$kurir, 'alamat_pengiriman' => '']], ['alamat_pengiriman', [...$kurir, 'alamat_pengiriman' => 'Jl. A']],
            ['alamat_pengiriman', [...$kurir, 'alamat_pengiriman' => str_repeat('a', 501)]],
            ['catatan_pembeli', ['catatan_pembeli' => str_repeat('a', 501)]],
        ] as [$kolom, $ubah]) {
            $this->pesan($ubah)->assertSessionHasErrors($kolom);
        }
        $this->assertSame(0, Order::count());
    }

    public function test_alamat_diabaikan_untuk_pickup(): void
    {
        $this->pesan(['alamat_pengiriman' => 'Jl. A', 'nama_pembeli' => str_repeat('a', 100)])->assertSessionHasNoErrors();

        $this->assertNull(Order::sole()->alamat_pengiriman);
    }

    public function test_halaman_menjelaskan_ongkir(): void
    {
        $this->get(route('checkout'))->assertSee('Ongkir belum termasuk total')->assertSee('WhatsApp');
    }

    // ------------------------------------------------------------ Voucher

    public function test_diskon_dihitung_di_server(): void
    {
        $kasus = [
            // Subtotal 99.999
            [['nilai_diskon' => 10], 9999], // 9.999,9 dibulatkan ke bawah
            [['nilai_diskon' => 50, 'maks_potongan' => 20000], 20000],
            [['nilai_diskon' => 10, 'maks_potongan' => 20000], 9999],
            [['tipe_diskon' => 'nominal', 'nilai_diskon' => 5000], 5000],
            [['tipe_diskon' => 'nominal', 'nilai_diskon' => 99998], 99998],
        ];
        foreach ($kasus as $i => [$atribut, $diskon]) {
            $this->isiKeranjang($this->produk, 3);
            $this->produk->refresh()->update(['stock' => 10]);
            $v = $this->buatVoucher($this->usaha, ['kode_promo' => "DISKON{$i}", ...$atribut]);
            $this->pesan(['kode_promo' => $v->kode_promo])->assertSessionHasNoErrors();

            $o = Order::latest('id')->first();
            $this->assertSame([99999, $diskon, 99999 - $diskon, $v->id], [(int) $o->total_harga, (int) $o->diskon_nominal, (int) $o->total_bayar, $o->voucher_id]);
            $this->assertSame(0, $v->fresh()->jumlah_terpakai);
        }
    }

    public function test_voucher_yang_tidak_memenuhi_syarat_ditolak_dengan_pesan_jelas(): void
    {
        $usahaLain = $this->buatUsaha($this->buatAlumni());
        $kasus = [
            'tidak ditemukan' => 'NGAWUR',
            'bukan untuk usaha' => $this->buatVoucher($usahaLain)->kode_promo,
            'tidak aktif' => $this->buatVoucher($this->usaha, ['is_active' => false])->kode_promo,
            'belum berlaku' => $this->buatVoucher($this->usaha, ['tanggal_mulai' => now()->addHour()])->kode_promo,
            'kedaluwarsa' => $this->buatVoucher($this->usaha, ['tanggal_berakhir' => now()->subMinute()])->kode_promo,
            'Kuota' => $this->buatVoucher($this->usaha, ['kuota_penggunaan' => 2, 'jumlah_terpakai' => 2])->kode_promo,
            'Minimal pembelian' => $this->buatVoucher($this->usaha, ['min_pembelian' => 100000])->kode_promo,
            'kurang dari Rp 1' => $this->buatVoucher($this->usaha, ['nilai_diskon' => 100])->kode_promo,
            'kurang dari Rp 1.' => $this->buatVoucher($this->usaha, ['tipe_diskon' => 'nominal', 'nilai_diskon' => 200000])->kode_promo,
        ];
        foreach ($kasus as $teks => $kode) {
            $this->followingRedirects()->post(route('checkout.hitung'), ['kode_promo' => $kode])->assertOk()->assertSee($teks)->assertSee('Rp 99.999');
            $this->pesan(['kode_promo' => $kode])->assertSessionHasErrors('kode_promo');
        }
        $this->assertSame(0, Order::count());
    }

    public function test_kuota_menghitung_pesanan_pending_dan_kembali_setelah_batal(): void
    {
        $v = $this->buatVoucher($this->usaha, ['kode_promo' => 'KUOTA2', 'kuota_penggunaan' => 2, 'jumlah_terpakai' => 1]);
        $this->pesan(['kode_promo' => 'KUOTA2'])->assertSessionHasNoErrors();
        $this->isiKeranjang($this->produk, 3);
        $this->pesan(['kode_promo' => 'KUOTA2'])->assertSessionHasErrors('kode_promo');

        $this->post(route('pesanan.batalkan', Order::sole()));
        $this->pesan(['kode_promo' => 'KUOTA2'])->assertSessionHasNoErrors();
        $this->assertSame(1, $v->fresh()->jumlah_terpakai);
    }

    public function test_pesanan_lunas_tidak_dihitung_dua_kali_dalam_kuota(): void
    {
        $v = $this->buatVoucher($this->usaha, ['kode_promo' => 'KUOTA2', 'kuota_penggunaan' => 2, 'jumlah_terpakai' => 1]);
        $this->buatPesanan($this->pembeli, $this->produk, ['voucher_id' => $v->id]); // settlement, sudah tercatat di jumlah_terpakai

        $this->pesan(['kode_promo' => 'KUOTA2'])->assertSessionHasNoErrors();
    }

    public function test_pesanan_kedaluwarsa_melepas_stok_dan_kuota_sebelum_checkout_berikutnya(): void
    {
        $this->buatVoucher($this->usaha, ['kode_promo' => 'KUOTA1', 'kuota_penggunaan' => 1, 'tanggal_berakhir' => now()->addDays(9)]);
        $this->produk->update(['stock' => 3]);
        $this->pesan(['kode_promo' => 'KUOTA1'])->assertSessionHasNoErrors();
        $this->travel(25)->hours();
        $this->isiKeranjang($this->produk, 3);

        $this->pesan(['kode_promo' => 'KUOTA1'])->assertSessionHasNoErrors();
        $this->assertSame(['expire', 'pending'], Order::orderBy('id')->pluck('status_pembayaran')->all());
        $this->assertSame(0, $this->produk->fresh()->stock);
    }
}
