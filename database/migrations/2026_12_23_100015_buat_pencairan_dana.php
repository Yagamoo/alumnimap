<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan pencairan dana usaha beserta riwayatnya. Data rekening adalah salinan saat pengajuan.
 * Semua relasi restrict: usaha dan akun yang punya riwayat uang tidak bisa dihapus permanen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pencairan_dana', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->restrictOnDelete();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->decimal('jumlah', 14, 2);
            $table->string('nama_bank', 100);
            $table->text('nomor_rekening'); // terenkripsi
            $table->string('nama_pemilik', 150);
            $table->string('status', 20)->default('diajukan'); // diajukan, diproses, ditransfer, ditolak, dibatalkan
            $table->string('alasan_penolakan', 500)->nullable();
            $table->date('tanggal_transfer')->nullable();
            $table->string('nomor_referensi', 100)->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->string('catatan_admin', 500)->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('diselesaikan_oleh')->nullable()->constrained('users')->restrictOnDelete(); // yang mentransfer atau menolak
            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('diproses_at')->nullable();
            $table->timestamp('ditransfer_at')->nullable();
            $table->timestamp('ditolak_at')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status']);
            $table->index(['status', 'diajukan_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pencairan_dana');
    }
};
