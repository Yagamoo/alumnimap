<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Status pesanan terpisah dari status_pembayaran, ditambah cara penyerahan barang. */
return new class extends Migration
{
    private const WAKTU = ['diproses_at', 'siap_diambil_at', 'dikirim_at', 'selesai_at', 'dibatalkan_at'];

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status_pesanan', ['baru', 'diproses', 'siap_diambil', 'dikirim', 'selesai', 'dibatalkan'])->default('baru')->after('status_pembayaran');
            $table->enum('metode_penyerahan', ['pickup', 'kurir'])->default('pickup')->after('status_pesanan');
            $table->text('alamat_pengiriman')->nullable()->after('metode_penyerahan');
            $table->text('catatan_pembeli')->nullable()->after('alamat_pengiriman');
            foreach (self::WAKTU as $kolom) {
                $table->timestamp($kolom)->nullable();
            }
        });

        // Pesanan lama yang sudah lunas adalah data contoh dan dianggap tuntas.
        DB::table('orders')->where('status_pembayaran', 'settlement')
            ->update(['status_pesanan' => 'selesai', 'metode_penyerahan' => 'pickup']);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['status_pesanan', 'metode_penyerahan', 'alamat_pengiriman', 'catatan_pembeli', ...self::WAKTU]);
        });
    }
};
