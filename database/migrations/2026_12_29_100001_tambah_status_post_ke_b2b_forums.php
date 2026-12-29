<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penanda status postingan forum. Keputusan tim, 29 Desember 2026, belum disetujui dosen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('b2b_forums', function (Blueprint $table) {
            $table->enum('status_post', ['terbuka', 'bermitra', 'selesai'])->default('terbuka')->after('kategori_post');
        });
    }

    /** Isi postingan tidak berubah, hanya penandanya yang hilang. */
    public function down(): void
    {
        Schema::table('b2b_forums', fn (Blueprint $table) => $table->dropColumn('status_post'));
    }
};
