<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Nomor pesanan di sisi Midtrans, terpisah dari nomor invoice yang dilihat pengguna. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('midtrans_payments', function (Blueprint $table) {
            $table->string('midtrans_order_id', 50)->nullable()->after('order_id');
        });

        // Pembayaran lama sudah terdaftar di Midtrans dengan nomor invoice.
        DB::table('midtrans_payments')->update([
            'midtrans_order_id' => DB::raw('(select orders.order_number from orders where orders.id = midtrans_payments.order_id)'),
        ]);

        Schema::table('midtrans_payments', function (Blueprint $table) {
            $table->string('midtrans_order_id', 50)->nullable(false)->change();
            $table->unique('midtrans_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('midtrans_payments', function (Blueprint $table) {
            $table->dropUnique(['midtrans_order_id']);
            $table->dropColumn('midtrans_order_id');
        });
    }
};
