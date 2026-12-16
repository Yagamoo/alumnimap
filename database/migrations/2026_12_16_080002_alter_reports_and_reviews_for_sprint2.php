<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Perluas alasan laporan dan tambah status "investigasi".
        Schema::table('business_reports', function (Blueprint $table) {
            $table->enum('alasan_laporan', [
                'tutup', 'pindah_lokasi', 'penipuan', 'klaim_palsu', 'alamat_fiktif', 'konten_melanggar', 'lainnya',
            ])->change();
            $table->enum('status_laporan', ['pending', 'investigasi', 'resolved', 'dismissed'])
                ->default('pending')->change();
        });

        Schema::table('business_reports', function (Blueprint $table) {
            $table->text('catatan_admin')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
        });

        // Satu ulasan per akun per usaha. Duplikat lama (jika ada) dihapus, sisakan yang pertama.
        $duplikat = DB::table('reviews')
            ->select('business_id', 'user_id', DB::raw('MIN(id) as simpan_id'))
            ->whereNotNull('user_id')
            ->groupBy('business_id', 'user_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplikat as $d) {
            DB::table('reviews')
                ->where('business_id', $d->business_id)
                ->where('user_id', $d->user_id)
                ->where('id', '!=', $d->simpan_id)
                ->delete();
        }

        Schema::table('reviews', function (Blueprint $table) {
            $table->unique(['business_id', 'user_id'], 'reviews_business_user_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique('reviews_business_user_unique');
        });

        Schema::table('business_reports', function (Blueprint $table) {
            $table->dropForeign(['handled_by']);
            $table->dropColumn(['catatan_admin', 'handled_by', 'handled_at']);
        });

        DB::table('business_reports')->where('status_laporan', 'investigasi')->update(['status_laporan' => 'pending']);
        DB::table('business_reports')
            ->whereIn('alasan_laporan', ['klaim_palsu', 'alamat_fiktif', 'konten_melanggar'])
            ->update(['alasan_laporan' => 'lainnya']);

        Schema::table('business_reports', function (Blueprint $table) {
            $table->enum('alasan_laporan', ['tutup', 'pindah_lokasi', 'penipuan', 'lainnya'])->change();
            $table->enum('status_laporan', ['pending', 'resolved', 'dismissed'])->default('pending')->change();
        });
    }
};
