<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('promo_vouchers')->nullOnDelete();
            $table->string('nama_pembeli', 100);
            $table->string('no_wa_pembeli', 20);
            $table->decimal('diskon_nominal', 12, 2)->default(0);
            $table->decimal('total_harga', 12, 2);
            $table->decimal('total_bayar', 12, 2);
            $table->enum('status_pembayaran', ['pending', 'settlement', 'expire', 'cancel', 'deny'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
