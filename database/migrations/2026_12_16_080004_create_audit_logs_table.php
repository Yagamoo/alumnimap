<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 60)->index();
            $table->string('target_tipe', 60)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('keterangan', 500);
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['target_tipe', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
