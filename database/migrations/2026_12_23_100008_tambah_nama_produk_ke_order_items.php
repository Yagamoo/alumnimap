<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Salinan nama produk saat dibeli, supaya riwayat tidak berubah ketika produknya diganti nama. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('nama_produk', 150)->nullable()->after('product_id');
        });

        DB::table('order_items')->update([
            'nama_produk' => DB::raw('(select products.nama_produk from products where products.id = order_items.product_id)'),
        ]);

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('nama_produk', 150)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('nama_produk');
        });
    }
};
