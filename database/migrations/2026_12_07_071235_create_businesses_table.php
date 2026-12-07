<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_id')->constrained('alumni_profiles')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('business_categories')->restrictOnDelete();
            $table->string('nama_usaha', 150);
            $table->text('deskripsi')->nullable();
            $table->text('alamat_lengkap');
            $table->string('provinsi', 100)->nullable()->index();
            $table->string('kota_kabupaten', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->string('jam_operasional', 100)->nullable();
            $table->string('kontak_bisnis', 50)->nullable();
            $table->string('link_website_sosmed', 255)->nullable();
            $table->string('logo_bisnis', 255)->nullable();
            $table->string('foto_sampul', 255)->nullable();
            $table->json('tags')->nullable();
            $table->enum('status_verifikasi', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('alasan_penolakan')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};