<?php

namespace Tests\Feature\TahapC;

use App\Models\Business;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class KeranjangTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    private Product $produk;

    private User $pembeli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usaha = $this->buatUsaha($this->buatAlumni());
        $this->produk = $this->buatProduk($this->usaha);
        $this->pembeli = $this->buatMasyarakat();
        $this->actingAs($this->pembeli);
    }

    private function tambah(Product $produk, array $data = [])
    {
        return $this->from($produk->business->url())->post(route('keranjang.tambah', $produk), ['jumlah' => 1, ...$data]);
    }

    private function isi(): array
    {
        return CartItem::orderBy('id')->pluck('jumlah', 'product_id')->all();
    }

    // ------------------------------------------------------------ Akses

    public function test_masyarakat_dan_alumni_bisa_belanja_admin_ditolak(): void
    {
        $this->tambah($this->produk)->assertSessionHas('success');
        $this->actingAs($this->buatAlumni()->user);
        $this->tambah($this->produk)->assertSessionHas('success');

        $this->actingAs($this->buatAdmin());
        $this->tambah($this->produk)->assertForbidden();
        $this->get(route('keranjang.index'))->assertForbidden();
        $this->get(route('checkout'))->assertForbidden();
        $this->post(route('checkout.store'))->assertForbidden();
        $this->get($this->usaha->url())->assertDontSee('Tambah ke Keranjang');
        $this->assertSame(2, CartItem::count());
    }

    public function test_tamu_diarahkan_login_lalu_kembali_ke_halaman_usaha(): void
    {
        auth()->logout();
        $this->get($this->usaha->url())->assertSee('Tambah ke Keranjang');
        $this->tambah($this->produk)->assertRedirect(route('login'));

        $this->post(route('login.store'), ['login' => $this->pembeli->email, 'password' => 'password'])->assertRedirect($this->usaha->url());
        $this->assertSame(0, CartItem::count());
    }

    public function test_pemilik_tidak_bisa_membeli_dari_usahanya_sendiri(): void
    {
        $this->actingAs($this->usaha->alumniProfile->user);

        $this->get($this->usaha->url())->assertDontSee('Tambah ke Keranjang');
        $this->tambah($this->produk)->assertSessionHas('error');
        $this->assertSame(0, CartItem::count());
    }

    public function test_keranjang_orang_lain_tidak_bisa_diubah(): void
    {
        $this->tambah($this->produk);
        $item = CartItem::sole();
        $this->actingAs($this->buatMasyarakat('Orang Lain'));

        $this->patch(route('keranjang.ubah', $item), ['jumlah' => 5])->assertForbidden();
        $this->delete(route('keranjang.hapus', $item))->assertForbidden();
        $this->delete(route('keranjang.kosongkan'));
        $this->assertSame([$this->produk->id => 1], $this->isi());
    }

    // ------------------------------------------------------------ Isi

    public function test_tambah_ubah_dan_hapus_barang(): void
    {
        $this->tambah($this->produk, ['jumlah' => 2]);
        $this->tambah($this->produk, ['jumlah' => 3]);
        $this->assertSame([$this->produk->id => 5], $this->isi());

        $this->patch(route('keranjang.ubah', CartItem::sole()), ['jumlah' => 10])->assertSessionHasNoErrors();
        $this->get(route('keranjang.index'))->assertOk()->assertSee('Kopi Susu')->assertSee('Rp 200.000');

        $this->delete(route('keranjang.hapus', CartItem::sole()))->assertSessionHas('success');
        $this->get(route('keranjang.index'))->assertOk()->assertSee('Keranjang masih kosong');
    }

    public function test_jumlah_harus_bilangan_bulat_dan_tidak_melebihi_stok(): void
    {
        foreach (['0', '-1', '1.5', 'abc', '', '99999999999999999999'] as $jumlah) {
            $this->tambah($this->produk, ['jumlah' => $jumlah])->assertSessionHasErrors('jumlah');
        }
        $this->tambah($this->produk, ['jumlah' => 11])->assertSessionHas('error');
        $this->assertSame([], $this->isi());

        $this->tambah($this->produk, ['jumlah' => 6]);
        $this->tambah($this->produk, ['jumlah' => 5])->assertSessionHas('error');
        $this->patch(route('keranjang.ubah', CartItem::sole()), ['jumlah' => 11])->assertSessionHas('error');
        $this->assertSame([$this->produk->id => 6], $this->isi());
    }

    public function test_produk_yang_tidak_dijual_tidak_bisa_ditambahkan(): void
    {
        $this->tambah($this->buatProduk($this->usaha, ['is_active' => false]))->assertSessionHas('error');
        $this->tambah($this->buatProduk($this->usaha, ['stock' => 0]))->assertSessionHas('error');
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $this->tambah($this->produk)->assertSessionHas('error');

        $terhapus = $this->buatProduk($this->usaha);
        $terhapus->delete();
        $this->post(route('keranjang.tambah', $terhapus), ['jumlah' => 1])->assertNotFound();
        $this->assertSame([], $this->isi());
    }

    public function test_barang_dari_usaha_lain_butuh_konfirmasi_untuk_mengosongkan_keranjang(): void
    {
        $lain = $this->buatProduk($this->buatUsaha($this->buatAlumni(), 'approved', ['nama_usaha' => 'Usaha Kedua']), ['nama_produk' => 'Teh Hijau']);
        $this->tambah($this->produk);

        $this->tambah($lain, ['jumlah' => 2])->assertRedirect($lain->business->url())->assertSessionHas('konfirmasi_ganti');
        $this->assertSame([$this->produk->id => 1], $this->isi());
        $this->get($lain->business->url())->assertSee('Kosongkan keranjang lama?')->assertSee('Teh Hijau');

        $this->tambah($lain, ['jumlah' => 2, 'ganti' => '1'])->assertSessionHas('success');
        $this->assertSame([$lain->id => 2], $this->isi());
    }

    public function test_konfirmasi_ganti_tidak_mengosongkan_keranjang_jika_barang_baru_tidak_sah(): void
    {
        $lain = $this->buatProduk($this->buatUsaha($this->buatAlumni()), ['stock' => 0]);
        $this->tambah($this->produk);

        $this->tambah($lain, ['ganti' => '1'])->assertSessionHas('error');
        $this->assertSame([$this->produk->id => 1], $this->isi());
    }

    public function test_jumlah_barang_tampil_di_navbar(): void
    {
        $this->tambah($this->produk, ['jumlah' => 3]);
        $this->tambah($this->buatProduk($this->usaha), ['jumlah' => 4]);

        $this->get(route('beranda'))->assertSee('data-jumlah-keranjang="7"', false);
        auth()->logout();
        $this->get(route('beranda'))->assertDontSee('data-jumlah-keranjang', false);
    }

    // ------------------------------------------------------------ Barang bermasalah

    public function test_barang_bermasalah_ditandai_dan_memblokir_checkout(): void
    {
        $kasus = [
            'sudah dihapus penjual' => fn () => $this->produk->delete(),
            'sedang tidak dijual' => fn () => $this->produk->update(['is_active' => false]),
            'Stok habis' => fn () => $this->produk->update(['stock' => 0]),
            'Stok tersisa 1' => fn () => $this->produk->update(['stock' => 1]),
            'tidak menerima pesanan' => fn () => $this->usaha->update(['status_verifikasi' => 'pending']),
        ];
        $this->tambah($this->produk, ['jumlah' => 2]);

        foreach ($kasus as $teks => $rusak) {
            $rusak();
            $this->get(route('keranjang.index'))->assertOk()->assertSee($teks)->assertDontSee(route('checkout'));
            $this->get(route('checkout'))->assertRedirect(route('keranjang.index'))->assertSessionHas('error');
            $this->produk->restore();
            $this->produk->update(['is_active' => true, 'stock' => 10]);
            $this->usaha->update(['status_verifikasi' => 'approved']);
        }
        $this->get(route('keranjang.index'))->assertSee(route('checkout'));

        // Usaha terhapus, lalu akun pemiliknya terhapus: halaman tetap terbuka.
        $this->usaha->delete();
        $this->get(route('keranjang.index'))->assertOk()->assertSee('tidak menerima pesanan');
        $this->usaha->restore();
        $this->usaha->alumniProfile->user->delete();
        $this->get(route('keranjang.index'))->assertOk()->assertSee('tidak menerima pesanan');
        $this->delete(route('keranjang.hapus', CartItem::sole()))->assertSessionHas('success');
    }

    public function test_total_yang_tidak_muat_di_kolom_pesanan_memblokir_checkout(): void
    {
        $mahal = $this->buatProduk($this->usaha, ['harga' => 999999999, 'stock' => 100]);
        $this->tambah($mahal, ['jumlah' => 10]);
        $this->get(route('checkout'))->assertOk();
        $this->tambah($mahal, ['jumlah' => 1]);

        $this->get(route('keranjang.index'))->assertSee('melebihi batas');
        $this->get(route('checkout'))->assertRedirect(route('keranjang.index'));
    }
}
