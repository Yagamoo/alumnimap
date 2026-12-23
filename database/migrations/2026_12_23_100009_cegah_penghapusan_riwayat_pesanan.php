<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Produk, usaha, dan pengguna yang punya riwayat pesanan tidak bisa dihapus permanen (cascade menjadi restrict). */
return new class extends Migration
{
    public function up(): void
    {
        $this->ubah('restrict');
    }

    public function down(): void
    {
        $this->ubah('cascade');
    }

    private function ubah(string $aturan): void
    {
        Schema::table('order_items', function (Blueprint $table) use ($aturan) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->onDelete($aturan);
        });
        Schema::table('orders', function (Blueprint $table) use ($aturan) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['business_id']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete($aturan);
            $table->foreign('business_id')->references('id')->on('businesses')->onDelete($aturan);
        });
    }
};
