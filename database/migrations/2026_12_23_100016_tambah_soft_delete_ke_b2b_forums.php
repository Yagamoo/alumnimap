<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('b2b_forums', fn (Blueprint $table) => $table->softDeletes());
    }

    /** Hati-hati: setelah rollback, postingan yang sudah dihapus tampil lagi karena penandanya hilang. */
    public function down(): void
    {
        Schema::table('b2b_forums', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
