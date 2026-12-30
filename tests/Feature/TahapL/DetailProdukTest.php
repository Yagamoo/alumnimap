<?php

namespace Tests\Feature\TahapL;

use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\BuatData;
use Tests\TestCase;

/** Halaman detail produk: use case Katalog Produk (SRS 4.2 dan 4.3.3). */
class DetailProdukTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    private Product $produk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usaha = $this->buatUsaha($this->buatAlumni());
        $this->produk = $this->buatProduk($this->usaha, ['harga' => 25000, 'stock' => 12, 'deskripsi_produk' => "Baris satu.\nBaris dua <b>tebal</b>."]);
    }

    public function test_tamu_melihat_semua_informasi_produk(): void
    {
        Storage::fake('public');
        foreach (['a', 'b'] as $f) {
            Storage::disk('public')->put("produk/{$f}.png", 'x');
            $this->produk->fotoProducts()->create(['foto_produk' => "produk/{$f}.png"]);
        }
        $lain = $this->buatProduk($this->usaha, ['nama_produk' => 'Roti Bakar']);
        $nonaktif = $this->buatProduk($this->usaha, ['nama_produk' => 'Menu Rahasia', 'is_active' => false]);
        $orang = $this->buatProduk($this->buatUsaha($this->buatAlumni()), ['nama_produk' => 'Produk Usaha Lain']);

        $this->get($this->produk->url())->assertOk()
            ->assertSee(['Kopi Susu', 'Rp 25.000', 'Stok 12', 'Kopi Uji Coba', $this->usaha->url(), 'produk/a.png', 'produk/b.png'])
            ->assertSee('Baris dua &lt;b&gt;tebal&lt;/b&gt;.', false)
            ->assertSee(route('keranjang.tambah', $this->produk))
            ->assertSee($lain->url())->assertDontSee($nonaktif->nama_produk)->assertDontSee($orang->nama_produk);
    }

    public function test_alamat_tanpa_nama_atau_nama_lama_diarahkan(): void
    {
        $this->assertStringEndsWith("/produk/{$this->produk->id}/kopi-susu", $this->produk->url());
        $this->get("/produk/{$this->produk->id}")->assertRedirect($this->produk->url());
        $this->get("/produk/{$this->produk->id}/nama-lama")->assertRedirect($this->produk->url());
        $this->get('/produk/abc')->assertNotFound();
        $this->get('/produk/999999')->assertNotFound();
        // Nama yang tidak punya padanan huruf Latin tidak boleh membuat pengalihan berulang.
        $this->produk->update(['nama_produk' => '٣']);
        $this->followingRedirects()->get($this->produk->fresh()->url())->assertOk();
    }

    public function test_produk_atau_usaha_yang_tidak_tampil_publik_tidak_bisa_dibuka_siapa_pun(): void
    {
        $pemilik = $this->usaha->alumniProfile->user;
        $periksa = function (string $sebab) use ($pemilik) {
            foreach ([null, $this->buatMasyarakat(), $this->buatAdmin(), $pemilik->fresh()] as $user) {
                $user ? $this->actingAs($user) : $this->app['auth']->forgetGuards();
                $status = $this->get("/produk/{$this->produk->id}/kopi-susu")->status();
                $user?->status_akun === 'suspended' ? $this->assertNotSame(200, $status, $sebab) : $this->assertSame(404, $status, $sebab);
            }
            $this->app['auth']->forgetGuards();
        };
        $this->produk->update(['is_active' => false]);
        $periksa('nonaktif');
        $this->produk->update(['is_active' => true]);

        foreach (['draft', 'pending', 'rejected', 'suspended'] as $status) {
            $this->usaha->update(['status_verifikasi' => $status]);
            $periksa("usaha {$status}");
        }
        $this->usaha->update(['status_verifikasi' => 'approved']);
        $pemilik->update(['status_akun' => 'suspended']);
        $periksa('akun pemilik disuspend');
        $pemilik->update(['status_akun' => 'active']);
        $this->get($this->produk->url())->assertOk();

        $this->usaha->delete();
        $periksa('usaha dihapus');
        $this->usaha->restore();
        $this->produk->delete();
        $periksa('produk dihapus');
    }

    public function test_tombol_beli_mengikuti_peran_dan_stok(): void
    {
        $tambah = route('keranjang.tambah', $this->produk);
        $this->actingAs($this->usaha->alumniProfile->user)->get($this->produk->url())->assertOk()->assertDontSee($tambah)->assertSee('Ini produk Anda sendiri');
        $this->from($this->produk->url())->post($tambah, ['jumlah' => 1])->assertRedirect($this->produk->url())->assertSessionHas('error', 'Anda tidak bisa membeli dari usaha milik sendiri.');
        $this->actingAs($this->buatAdmin())->get($this->produk->url())->assertOk()->assertDontSee($tambah);

        $this->actingAs($this->buatMasyarakat())->from($this->produk->url())->post($tambah, ['jumlah' => 3])->assertRedirect($this->produk->url())->assertSessionHas('success');
        $this->produk->update(['stock' => 0]);
        $this->get($this->produk->url())->assertOk()->assertSee('Stok habis')->assertDontSee($tambah);
    }

    public function test_ganti_keranjang_dikonfirmasi_di_halaman_produk(): void
    {
        $lain = $this->buatProduk($this->buatUsaha($this->buatAlumni(), atribut: ['nama_usaha' => 'Usaha Kedua']));
        $this->actingAs($this->buatMasyarakat())->post(route('keranjang.tambah', $lain), ['jumlah' => 1]);
        $this->followingRedirects()->from($this->produk->url())->post(route('keranjang.tambah', $this->produk), ['jumlah' => 2])
            ->assertOk()->assertSee('Kosongkan keranjang lama?')->assertSee('Usaha Kedua')->assertSee('Rp 25.000');
    }

    public function test_halaman_usaha_keranjang_dan_pesanan_mengarah_ke_detail_selama_bisa_dibuka(): void
    {
        $pembeli = $this->buatMasyarakat();
        $pembeli->cartItems()->create(['product_id' => $this->produk->id, 'jumlah' => 1]);
        $pesanan = $this->buatPesanan($pembeli, $this->produk);
        $url = $this->produk->url();
        $halaman = [$this->usaha->url(), route('keranjang.index'), route('pesanan.show', $pesanan)];

        $this->actingAs($pembeli);
        foreach ($halaman as $h) {
            $this->get($h)->assertOk()->assertSee($url);
        }
        $this->lihatPenjual($pesanan)->assertSee($url);

        $this->produk->update(['is_active' => false]);
        foreach ($halaman as $h) {
            $this->actingAs($pembeli)->get($h)->assertOk()->assertDontSee($url);
        }
        $this->lihatPenjual($pesanan)->assertDontSee($url);

        // Produk, lalu usahanya, dihapus: pesanan lama tetap terbuka dengan nama barangnya.
        $this->produk->update(['is_active' => true]);
        $this->produk->delete();
        foreach ([1, 2] as $_) {
            $this->actingAs($pembeli)->get(route('pesanan.show', $pesanan))->assertOk()->assertSee('Kopi Susu')->assertDontSee($url);
            $this->get(route('keranjang.index'))->assertOk()->assertDontSee($url);
            $this->usaha->delete();
        }
    }

    private function lihatPenjual($pesanan)
    {
        return $this->actingAs($this->usaha->alumniProfile->user)->get(route('portal.pesanan.show', $pesanan))->assertOk();
    }

    public function test_pratinjau_usaha_yang_belum_disetujui_tidak_menautkan_produk(): void
    {
        $this->usaha->update(['status_verifikasi' => 'pending']);
        $this->actingAs($this->usaha->alumniProfile->user)->get($this->usaha->url())->assertOk()->assertSee('Kopi Susu')->assertDontSee($this->produk->url());
    }

    public function test_membuka_produk_tidak_dihitung_sebagai_kunjungan_profil(): void
    {
        $this->get($this->produk->url())->assertOk();
        $this->assertSame(0, $this->usaha->analytics()->count());
    }

    public function test_nomor_pribadi_pemilik_tidak_ada_di_halaman_produk(): void
    {
        $this->usaha->update(['kontak_bisnis' => '6281300000011']);
        User::factory()->create();
        $this->get($this->produk->url())->assertSee('6281300000011')->assertDontSee('81234567890');
    }
}
