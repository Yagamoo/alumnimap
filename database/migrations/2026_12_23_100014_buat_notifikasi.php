<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kunci', 150); // satu kejadian hanya memberi tahu satu penerima sekali
            $table->string('judul', 100);
            $table->string('pesan', 500);
            $table->string('tautan', 255); // path di dalam aplikasi
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'kunci']);
            $table->index(['user_id', 'dibaca_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
