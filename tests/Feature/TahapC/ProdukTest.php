<?php

namespace Tests\Feature\TahapC;

use App\Models\AlumniProfile;
use App\Models\Business;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\BuatData;
use Tests\TestCase;

class ProdukTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private AlumniProfile $pemilik;

    private Business $usaha;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->pemilik = $this->buatAlumni();
        $this->usaha = $this->buatUsaha($this->pemilik);
        $this->actingAs($this->pemilik->user);
    }

    private function isian(array $ubah = []): array
    {
        return ['nama_produk' => 'Biji Kopi 250g', 'deskripsi_produk' => 'Sangrai sedang.', 'harga' => 85000, 'stock' => 15, 'is_active' => '1', ...$ubah];
    }

    private function tambah(array $ubah = [])
    {
        return $this->post(route('portal.produk.store', $this->usaha), $this->isian($ubah));
    }

    /** @return UploadedFile[] */
    private function foto(int $n): array
    {
        return array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg", 20, 20), range(1, $n));
    }

    // ------------------------------------------------------------ Akses

    public function test_alumni_lain_masyarakat_dan_admin_ditolak(): void
    {
        $produk = $this->buatProduk($this->usaha);
        $foto = $produk->fotoProducts()->create(['foto_produk' => 'produk/a.jpg']);
        $lain = $this->buatAlumni();
        $this->buatUsaha($lain);

        foreach ([$lain->user, $this->buatMasyarakat(), $this->buatAdmin()] as $user) {
            $this->actingAs($user);
            $this->get(route('portal.produk.create', $this->usaha))->assertForbidden();
            $this->post(route('portal.produk.store', $this->usaha), $this->isian())->assertForbidden();
            $this->get(route('portal.produk.edit', $produk))->assertForbidden();
            $this->put(route('portal.produk.update', $produk), $this->isian())->assertForbidden();
            $this->post(route('portal.produk.status', $produk), ['is_active' => '0'])->assertForbidden();
            $this->delete(route('portal.produk.foto.destroy', [$produk, $foto]))->assertForbidden();
            $this->delete(route('portal.produk.destroy', $produk))->assertForbidden();
        }
        $this->actingAs($lain->user)->get(route('portal.produk.index', ['usaha' => $this->usaha->id]))->assertNotFound();

        $this->assertSame(1, Product::count());
        $this->assertSame('Kopi Susu', $produk->fresh()->nama_produk);
        $this->assertTrue($produk->fresh()->is_active);
        $this->assertSame(1, $produk->fotoProducts()->count());

        auth()->logout();
        $this->get(route('portal.produk.index'))->assertRedirect(route('login'));
    }

    public function test_usaha_belum_approved_hanya_bisa_melihat_dan_alasannya_tampil(): void
    {
        $produk = $this->buatProduk($this->usaha, ['nama_produk' => 'Produk Terkunci']);
        $alasan = ['draft' => 'masih draft', 'pending' => 'menunggu verifikasi', 'rejected' => 'Alamat palsu', 'suspended' => 'Melanggar aturan'];

        foreach ($alasan as $status => $teks) {
            $this->usaha->update(['status_verifikasi' => $status, 'alasan_penolakan' => 'Alamat palsu', 'alasan_suspend' => 'Melanggar aturan']);

            $this->get(route('portal.produk.index', ['usaha' => $this->usaha->id]))->assertOk()
                ->assertSee('Produk Terkunci')->assertSee($teks)
                ->assertDontSee(route('portal.produk.create', $this->usaha))->assertDontSee(route('portal.produk.edit', $produk));
            $this->get(route('portal.produk.create', $this->usaha))->assertForbidden();
            $this->tambah()->assertForbidden();
            $this->get(route('portal.produk.edit', $produk))->assertForbidden();
            $this->put(route('portal.produk.update', $produk), $this->isian())->assertForbidden();
            $this->post(route('portal.produk.status', $produk), ['is_active' => '0'])->assertForbidden();
            $this->delete(route('portal.produk.destroy', $produk))->assertForbidden();
        }
        $this->assertSame(1, Product::count());
    }

    public function test_menu_produk_dan_voucher_ada_di_portal(): void
    {
        $this->get(route('portal.dashboard'))->assertSee(route('portal.produk.index'))->assertSee(route('portal.voucher.index'));
    }

    public function test_alumni_tanpa_usaha_tetap_bisa_membuka_halaman(): void
    {
        $this->actingAs($this->buatAlumni()->user);

        $this->get(route('portal.produk.index'))->assertOk()->assertSee('Belum ada usaha');
        $this->get(route('portal.voucher.index'))->assertOk()->assertSee('Belum ada usaha');
    }

    // ------------------------------------------------------------ Simpan & validasi

    public function test_tambah_dan_ubah_produk(): void
    {
        $this->get(route('portal.produk.create', $this->usaha))->assertOk();
        $this->tambah(['foto' => $this->foto(2), 'business_id' => 999])->assertSessionHasNoErrors()->assertRedirect(route('portal.produk.index', ['usaha' => $this->usaha->id]));

        $produk = Product::sole();
        $this->assertSame($this->usaha->id, $produk->business_id);
        $this->assertSame(2, $produk->fotoProducts()->count());
        Storage::disk('public')->assertExists($produk->fotoProducts->pluck('foto_produk')->all());

        $this->get(route('portal.produk.edit', $produk))->assertOk()->assertSee('value="85000"', false);
        $this->put(route('portal.produk.update', $produk), $this->isian(['stock_awal' => 15, 'nama_produk' => 'Nama Baru', 'stock' => 0, 'is_active' => '0']))->assertSessionHasNoErrors();
        $produk->refresh();
        $this->assertSame(['Nama Baru', 0, false], [$produk->nama_produk, $produk->stock, $produk->is_active]);
    }

    public function test_nilai_produk_yang_tidak_sah_ditolak(): void
    {
        $salah = [
            'nama_produk' => ['', 'Kopi <b>', 'Kopi & Teh', str_repeat('a', 151)],
            'harga' => ['', '99', '1000.5', '10.000', '1e5', '-5000', 'abc', '1000000000', '99999999999999999999'],
            'stock' => ['', '-1', '1.5', 'abc', '1000001', '99999999999999999999'],
        ];
        foreach ($salah as $kolom => $daftar) {
            foreach ($daftar as $nilai) {
                $this->tambah([$kolom => $nilai])->assertSessionHasErrors($kolom);
            }
        }
        $this->assertSame(0, Product::count());

        $this->tambah(['nama_produk' => str_repeat('a', 150), 'harga' => '100', 'stock' => '0'])->assertSessionHasNoErrors();
        $this->tambah(['harga' => '999999999', 'stock' => '1000000'])->assertSessionHasNoErrors();
    }

    // ------------------------------------------------------------ Stok saat ada pesanan masuk

    public function test_stok_yang_tidak_diubah_penjual_tidak_menimpa_stok_terbaru(): void
    {
        $produk = $this->buatProduk($this->usaha, ['stock' => 10]);
        $this->get(route('portal.produk.edit', $produk))->assertSee('name="stock_awal" value="10"', false);
        $produk->decrement('stock', 3); // pesanan masuk saat form terbuka

        $this->put(route('portal.produk.update', $produk), $this->isian(['nama_produk' => 'Nama Baru', 'stock' => 10, 'stock_awal' => 10]))
            ->assertSessionHasNoErrors();

        $this->assertSame(['Nama Baru', 7], [$produk->fresh()->nama_produk, $produk->fresh()->stock]);
    }

    public function test_perubahan_stok_ditolak_jika_stok_sudah_berbeda_dan_stok_terbaru_ditampilkan(): void
    {
        $produk = $this->buatProduk($this->usaha, ['stock' => 10]);
        $produk->decrement('stock', 3);
        $edit = route('portal.produk.edit', $produk);

        $this->from($edit)->put(route('portal.produk.update', $produk), $this->isian(['nama_produk' => 'Nama Baru', 'stock' => 20, 'stock_awal' => 10, 'foto' => $this->foto(1)]))
            ->assertRedirect($edit)->assertSessionHasErrors('stock');
        $this->assertSame(['Kopi Susu', 7, 0], [$produk->fresh()->nama_produk, $produk->fresh()->stock, $produk->fotoProducts()->count()]);
        $this->get($edit)->assertSee('name="stock_awal" value="7"', false)->assertSee('name="stock" value="7"', false)->assertSee('Nama Baru');

        // Mengirim ulang dengan stok terbaru sebagai acuan berhasil.
        $this->put(route('portal.produk.update', $produk), $this->isian(['stock' => 20, 'stock_awal' => 7]))->assertSessionHasNoErrors();
        $this->assertSame(20, $produk->fresh()->stock);
    }

    public function test_kesalahan_di_kolom_lain_tidak_menghilangkan_stok_awal(): void
    {
        $produk = $this->buatProduk($this->usaha, ['stock' => 10]);
        $edit = route('portal.produk.edit', $produk);
        $this->from($edit)->put(route('portal.produk.update', $produk), $this->isian(['harga' => '1', 'stock' => 10, 'stock_awal' => 10]))->assertSessionHasErrors('harga');
        $produk->decrement('stock', 3);

        $this->get($edit)->assertSee('name="stock_awal" value="10"', false);
        $this->put(route('portal.produk.update', $produk), $this->isian(['stock_awal' => null]))->assertSessionHasErrors('stock_awal');
    }

    // ------------------------------------------------------------ Foto

    public function test_format_dan_ukuran_foto_diperiksa(): void
    {
        foreach ([
            UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('a.gif'),
            UploadedFile::fake()->image('a.jpg')->size(2049),
        ] as $berkas) {
            $this->tambah(['foto' => [$berkas]])->assertSessionHasErrors('foto.0');
        }
        $this->tambah(['foto' => [UploadedFile::fake()->image('a.png')->size(2048)]])->assertSessionHasNoErrors();
    }

    public function test_maksimal_lima_foto_termasuk_yang_sudah_ada(): void
    {
        $this->tambah(['foto' => $this->foto(6)])->assertSessionHasErrors('foto');
        $this->tambah(['foto' => $this->foto(4)])->assertSessionHasNoErrors();
        $produk = Product::sole();

        $this->put(route('portal.produk.update', $produk), $this->isian(['stock_awal' => 15, 'foto' => $this->foto(2)]))->assertSessionHasErrors('foto');
        $this->put(route('portal.produk.update', $produk), $this->isian(['stock_awal' => 15, 'foto' => $this->foto(1)]))->assertSessionHasNoErrors();
        $this->put(route('portal.produk.update', $produk), $this->isian(['stock_awal' => 15, 'foto' => $this->foto(1)]))->assertSessionHasErrors('foto');

        $this->assertSame(5, $produk->fotoProducts()->count());
    }

    public function test_foto_dihapus_satu_per_satu_dan_hanya_dari_produknya(): void
    {
        $this->tambah(['foto' => $this->foto(2)]);
        $produk = Product::sole();
        [$satu, $dua] = $produk->fotoProducts;
        $lain = $this->buatProduk($this->usaha);

        $this->delete(route('portal.produk.foto.destroy', [$lain, $satu]))->assertNotFound();
        $this->delete(route('portal.produk.foto.destroy', [$produk, $satu]))->assertSessionHas('success');

        $this->assertSame([$dua->id], $produk->fotoProducts()->pluck('id')->all());
        Storage::disk('public')->assertMissing($satu->foto_produk);
        Storage::disk('public')->assertExists($dua->foto_produk);
    }

    // ------------------------------------------------------------ Tampilan publik

    public function test_hapus_memakai_soft_delete_dan_berkas_foto_tetap_ada(): void
    {
        $this->tambah(['foto' => $this->foto(1)]);
        $produk = Product::sole();

        $this->delete(route('portal.produk.destroy', $produk))->assertSessionHas('success');

        $this->assertSoftDeleted($produk);
        Storage::disk('public')->assertExists($produk->fotoProducts()->sole()->foto_produk);
        $this->get(route('portal.produk.edit', $produk))->assertNotFound();
    }

    public function test_halaman_usaha_menampilkan_semua_produk_aktif_saja(): void
    {
        foreach (range(1, 12) as $i) {
            $this->buatProduk($this->usaha, ['nama_produk' => sprintf('Produk Nomor %02d', $i)]);
        }
        $this->buatProduk($this->usaha, ['nama_produk' => 'Produk Nonaktif', 'is_active' => false]);
        $this->buatProduk($this->usaha, ['nama_produk' => 'Produk Terhapus'])->delete();
        $this->buatProduk($this->usaha, ['nama_produk' => 'Produk Kosong', 'stock' => 0]);
        auth()->logout();

        $hal = $this->get($this->usaha->url())->assertOk();
        foreach (range(1, 12) as $i) {
            $hal->assertSee(sprintf('Produk Nomor %02d', $i));
        }
        $hal->assertSee('Rp 20.000')->assertSee('Produk Kosong')->assertSee('Stok habis')->assertSee('Belum ada foto')
            ->assertDontSee('Produk Nonaktif')->assertDontSee('Produk Terhapus')
            ->assertDontSee('Tambah ke Keranjang')->assertDontSee('sprint berikutnya');
        $this->assertSame(1, substr_count($hal->getContent(), 'Stok habis'));
    }

    public function test_pencarian_mengabaikan_produk_nonaktif_dan_terhapus(): void
    {
        $produk = $this->buatProduk($this->usaha, ['nama_produk' => 'Arabika', 'stock' => 0]);
        $cari = fn () => [
            $this->getJson(route('peta.data', ['q' => 'Arabika']))->json('total'),
            $this->get(route('direktori', ['q' => 'Arabika']))->viewData('usaha')->total(),
        ];
        $this->assertSame([1, 1], $cari());

        $this->post(route('portal.produk.status', $produk), ['is_active' => '0'])->assertSessionHas('success');
        $this->assertSame([0, 0], $cari());

        $this->post(route('portal.produk.status', $produk), ['is_active' => '1']);
        $this->assertSame([1, 1], $cari());
        $produk->delete();
        $this->assertSame([0, 0], $cari());
    }

    public function test_form_usaha_tidak_lagi_memuat_teks_escrow(): void
    {
        $this->get(route('portal.usaha.edit', $this->usaha))->assertOk()->assertDontSee('Escrow');
    }
}
