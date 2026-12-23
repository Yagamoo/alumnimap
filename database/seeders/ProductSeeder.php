<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\FotoProduct;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $business = Business::where('nama_usaha', 'Kopi Ringroad Amikom')->firstOrFail();

        $product1 = Product::updateOrCreate(
            ['business_id' => $business->id, 'nama_produk' => 'Es Kopi Susu Gula Aren 1L'],
            [
                'deskripsi_produk' => 'Kopi susu kemasan botol 1 liter siap minum untuk stok harian.',
                'harga' => 65000,
                'stock' => 25,
            ]
        );

        FotoProduct::updateOrCreate(
            ['product_id' => $product1->id, 'foto_produk' => 'products/kopi-susu-1l.jpg']
        );

        $product2 = Product::updateOrCreate(
            ['business_id' => $business->id, 'nama_produk' => 'Biji Kopi Arabika Merapi 250g'],
            [
                'deskripsi_produk' => 'Medium roast, cocok untuk manual brew V60 maupun espresso.',
                'harga' => 85000,
                'stock' => 15,
            ]
        );

        FotoProduct::updateOrCreate(
            ['product_id' => $product2->id, 'foto_produk' => 'products/arabika-merapi.jpg']
        );
    }
}
