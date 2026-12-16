<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable();
            $table->text('alasan_suspend')->nullable();
        });

        Schema::table('alumni_profiles', function (Blueprint $table) {
            $table->text('catatan_internal')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('alumni_profiles', function (Blueprint $table) {
            $table->dropColumn('catatan_internal');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['suspended_at', 'alasan_suspend']);
        });
    }
};
