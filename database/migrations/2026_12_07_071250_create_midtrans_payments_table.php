<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('midtrans_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->string('snap_token', 255)->nullable();
            $table->string('transaction_id', 255)->nullable()->unique();
            $table->string('payment_type', 50)->nullable();
            $table->string('pdf_url', 255)->nullable();
            $table->decimal('gross_amount', 12, 2);
            $table->string('transaction_status', 50)->default('pending');
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('midtrans_payments');
    }
};
