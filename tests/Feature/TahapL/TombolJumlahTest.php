<?php

namespace Tests\Feature\TahapL;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class TombolJumlahTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Product $kopi;

    private Product $roti;

    private User $pembeli;

    private CartItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $usaha = $this->buatUsaha($this->buatAlumni());
        $this->kopi = $this->buatProduk($usaha, ['harga' => 18000, 'stock' => 10]);
        $this->roti = $this->buatProduk($usaha, ['nama_produk' => 'Roti Bakar', 'harga' => 15000, 'stock' => 5]);
        $this->actingAs($this->pembeli = $this->buatMasyarakat());
        $this->item = $this->pembeli->cartItems()->create(['product_id' => $this->kopi->id, 'jumlah' => 2]);
        $this->pembeli->cartItems()->create(['product_id' => $this->roti->id, 'jumlah' => 1]);
    }

    private function simpan(mixed $jumlah)
    {
        return $this->patchJson(route('keranjang.ubah', $this->item), ['jumlah' => $jumlah]);
    }

    public function test_simpan_otomatis_menjawab_angka_hitungan_server(): void
    {
        $this->simpan(4)->assertOk()
            ->assertJsonPath("barang.{$this->item->id}", ['jumlah' => 4, 'subtotal' => 'Rp 72.000', 'masalah' => null, 'maks' => 10])
            ->assertJson(['subtotal' => 'Rp 87.000', 'penghalang' => null, 'jumlah_barang' => 5]);
        $this->assertSame(4, $this->item->fresh()->jumlah);
    }

    public function test_stok_yang_berkurang_ditolak_dengan_batas_terbaru(): void
    {
        $this->kopi->update(['stock' => 3]);
        $this->simpan(6)->assertUnprocessable()
            ->assertJson(['pesan' => 'Jumlah Kopi Susu tidak diubah. Stok tersisa 3.', 'penghalang' => null, 'subtotal' => 'Rp 51.000'])
            ->assertJsonPath("barang.{$this->item->id}.maks", 3)->assertJsonPath("barang.{$this->item->id}.jumlah", 2);
        $this->assertSame(2, $this->item->fresh()->jumlah);

        $this->kopi->update(['stock' => 1]);
        $this->simpan(5)->assertUnprocessable()->assertJsonPath("barang.{$this->item->id}.masalah", 'Stok tersisa 1.');
        $this->assertNotNull($this->simpan(5)->json('penghalang'));
        $this->simpan(1)->assertOk()->assertJsonPath('penghalang', null);
    }

    public function test_jumlah_tidak_sah_dan_keranjang_orang_lain_ditolak(): void
    {
        foreach ([0, -1, '1.5', 'abc', '', 1000001] as $salah) {
            $this->simpan($salah)->assertUnprocessable()->assertJsonValidationErrors('jumlah');
        }
        $this->actingAs($this->buatMasyarakat());
        $this->simpan(3)->assertForbidden();
        $this->assertSame(2, $this->item->fresh()->jumlah);
    }

    public function test_tombol_ubah_tetap_bekerja_tanpa_javascript(): void
    {
        $this->get(route('keranjang.index'))->assertOk()->assertSee(['Rp 36.000', 'Rp 51.000', '>Ubah</button>'], false);
        $this->from(route('keranjang.index'))->patch(route('keranjang.ubah', $this->item), ['jumlah' => 3])
            ->assertRedirect(route('keranjang.index'))->assertSessionHas('success', 'Jumlah barang diperbarui.');
        $this->assertSame(3, $this->item->fresh()->jumlah);
    }

    /** Halaman checkout yang terbuka sebelum jumlah berubah tidak boleh membuat pesanan dengan total lama atau total kiriman browser. */
    public function test_total_checkout_selalu_dihitung_server(): void
    {
        preg_match('/name="sidik" value="(\w+)"/', $this->get(route('checkout'))->assertSee('Rp 51.000')->getContent(), $lama);
        $this->simpan(4)->assertOk();
        $kirim = fn (string $sidik) => $this->post(route('checkout.store'), [
            'sidik' => $sidik, 'kunci' => fake()->uuid(), 'nama_pembeli' => 'Sari Dewi', 'no_wa_pembeli' => '081234567890', 'metode_penyerahan' => 'pickup', 'total' => 1, 'total_harga' => 1, 'subtotal' => 1, 'jumlah' => 1,
        ]);
        $kirim($lama[1])->assertRedirect(route('checkout'))->assertSessionHas('berubah');
        $this->assertSame(0, Order::count());

        preg_match('/name="sidik" value="(\w+)"/', $this->get(route('checkout'))->assertSee('Rp 87.000')->getContent(), $baru);
        $kirim($baru[1])->assertSessionHasNoErrors();
        $this->assertSame(87000, (int) Order::sole()->total_bayar);
    }

    public function test_pesan_batas_dihapus_saat_angka_yang_diketik_sudah_sesuai(): void
    {
        $this->get($this->kopi->url())->assertOk()->assertSee('@input="ketik()"', false);
        $js = file_get_contents(resource_path('js/jumlah.js'));
        $this->assertMatchesRegularExpression("/ketik\(\) \{\s+this\.baca\(\);\s+if \(this\.nilai === null \|\| \(this\.nilai >= this\.min && this\.nilai <= this\.maks\)\) this\.pesan = '';/", $js);
    }

    public function test_batas_tombol_mengikuti_stok_dan_punya_label(): void
    {
        $cek = function (string $url, string $nama, int $min, int $maks) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/min="'.$min.'" max="'.$maks.'"/', $html, $url);
            $this->assertStringContainsString("aria-label=\"Kurangi {$nama}\"", $html);
            $this->assertStringContainsString("aria-label=\"Tambah {$nama}\"", $html);
        };
        $cek($this->kopi->business->url(), 'jumlah Kopi Susu', 1, 10);
        $cek($this->kopi->url(), 'jumlah Kopi Susu', 1, 10);
        $cek(route('keranjang.index'), 'jumlah Roti Bakar', 1, 5);
        $this->actingAs($this->kopi->business->alumniProfile->user);
        $cek(route('portal.produk.edit', $this->kopi), 'stok', 0, 1000000);
    }
}
