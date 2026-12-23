<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Penanda pesanan yang butuh tindakan admin: perlu_refund atau perlu_admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('penanganan', 30)->nullable()->after('batas_bayar_at')->index();
            $table->string('penanganan_alasan', 255)->nullable()->after('penanganan');
            $table->timestamp('penanganan_at')->nullable()->after('penanganan_alasan');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['penanganan']);
            $table->dropColumn(['penanganan', 'penanganan_alasan', 'penanganan_at']);
        });
    }
};
