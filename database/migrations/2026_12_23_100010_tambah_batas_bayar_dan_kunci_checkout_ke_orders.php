<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Kosong untuk pesanan lama: pesanan itu tidak pernah kedaluwarsa otomatis.
            $table->timestamp('batas_bayar_at')->nullable()->after('catatan_pembeli');
            // Dibuat per halaman checkout, supaya tombol yang ditekan dua kali hanya menghasilkan satu pesanan.
            $table->uuid('kunci_checkout')->nullable()->after('order_number');
            $table->unique(['user_id', 'kunci_checkout']);
            $table->index(['status_pembayaran', 'batas_bayar_at']);
        });

        // Penghitung nomor invoice per hari. Barisnya terkunci selama pesanan dibuat.
        Schema::create('nomor_invoice', function (Blueprint $table) {
            $table->date('tanggal')->primary();
            $table->unsignedInteger('terakhir');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nomor_invoice');

        Schema::table('orders', function (Blueprint $table) {
            // MySQL menolak menghapus indeks unik jika hanya itu yang menopang foreign key user_id.
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id', 'kunci_checkout']);
            $table->dropIndex(['status_pembayaran', 'batas_bayar_at']);
            $table->dropColumn(['batas_bayar_at', 'kunci_checkout']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('restrict');
        });
    }
};
