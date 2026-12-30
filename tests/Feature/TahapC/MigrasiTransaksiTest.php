<?php

namespace Tests\Feature\TahapC;

use App\Models\Order;
use App\Models\OrderItem;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\BuatData;
use Tests\TestCase;

class MigrasiTransaksiTest extends TestCase
{
    use BuatData, RefreshDatabase;

    public function test_foreign_key_menolak_penghapusan_data_yang_punya_riwayat_pesanan(): void
    {
        $pemilik = $this->buatAlumni();
        $produk = $this->buatProduk($this->buatUsaha($pemilik));
        $pembeli = $this->buatMasyarakat();
        $this->buatPesanan($pembeli, $produk);

        foreach ([['products', $produk->id], ['businesses', $produk->business_id], ['users', $pembeli->id], ['users', $pemilik->user_id]] as [$tabel, $id]) {
            try {
                DB::table($tabel)->where('id', $id)->delete();
                $this->fail("{$tabel} #{$id} seharusnya tidak bisa dihapus.");
            } catch (QueryException $e) {
                $this->assertStringContainsStringIgnoringCase('foreign key', $e->getMessage());
            }
        }
        $this->assertSame([1, 1], [Order::count(), OrderItem::count()]);
    }

    public function test_keranjang_unik_per_pengguna_dan_produk(): void
    {
        $produk = $this->buatProduk($this->buatUsaha($this->buatAlumni()));
        $baris = ['user_id' => $this->buatMasyarakat()->id, 'product_id' => $produk->id, 'jumlah' => 1];
        DB::table('cart_items')->insert($baris);

        $this->expectException(QueryException::class);
        DB::table('cart_items')->insert($baris);
    }

    public function test_pesanan_baru_berstatus_baru(): void
    {
        $pesanan = $this->buatPesanan($this->buatMasyarakat(), $this->buatProduk($this->buatUsaha($this->buatAlumni())))->fresh();

        $this->assertSame('baru', $pesanan->status_pesanan);
    }

    public function test_seeder_mengisi_kolom_pesanan_yang_baru(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pesanan = Order::sole();
        $this->assertSame(['selesai', 'pickup'], [$pesanan->status_pesanan, $pesanan->metode_penyerahan]);
        $this->assertSame('Es Kopi Susu Gula Aren 1L', OrderItem::sole()->nama_produk);
    }

    public function test_menghapus_atau_mengganti_nama_produk_tidak_mengubah_riwayat_pesanan(): void
    {
        $pemilik = $this->buatAlumni();
        $produk = $this->buatProduk($this->buatUsaha($pemilik));
        $pesanan = $this->buatPesanan($this->buatMasyarakat(), $produk);

        $produk->update(['nama_produk' => 'Nama Baru']);
        $this->actingAs($pemilik->user)->delete(route('portal.produk.destroy', $produk))->assertSessionHas('success');

        $item = $pesanan->items()->sole();
        $this->assertSame('Kopi Susu', $item->nama_produk);
        $this->assertTrue($item->product->trashed());
    }
}
