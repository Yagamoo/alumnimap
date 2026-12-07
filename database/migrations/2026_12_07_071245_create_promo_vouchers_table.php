<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('kode_promo', 50)->unique();
            $table->text('deskripsi_promo')->nullable();
            $table->enum('tipe_diskon', ['persentase', 'nominal']);
            $table->decimal('nilai_diskon', 12, 2);
            $table->decimal('min_pembelian', 12, 2)->default(0);
            $table->decimal('maks_potongan', 12, 2)->nullable();
            $table->integer('kuota_penggunaan');
            $table->integer('jumlah_terpakai')->default(0);
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_berakhir');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_vouchers');
    }
};
