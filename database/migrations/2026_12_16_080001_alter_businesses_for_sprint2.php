<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi alter (data lama aman): jangan jalankan migrate:fresh.
 * - kolom profil usaha baru, NIB, galeri, jadwal operasional (JSON)
 * - status draft & suspended, verifikasi, soft delete
 * - latitude, longitude, alamat boleh kosong agar draft bisa disimpan
 */
return new class extends Migration
{
    private array $kolomBaru = [
        'bentuk_usaha', 'tahun_berdiri', 'jumlah_karyawan', 'slogan', 'kode_pos', 'email_bisnis', 'instagram',
        'radius_layanan_km', 'nomor_nib', 'file_nib', 'galeri', 'jadwal_operasional',
        'verified_at', 'verified_by', 'catatan_internal', 'suspended_at', 'alasan_suspend',
    ];

    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('bentuk_usaha', 20)->nullable()->after('nama_usaha');
            $table->year('tahun_berdiri')->nullable()->after('bentuk_usaha');
            $table->string('jumlah_karyawan', 20)->nullable()->after('tahun_berdiri');
            $table->string('slogan', 150)->nullable()->after('jumlah_karyawan');
            $table->string('kode_pos', 10)->nullable();
            $table->string('email_bisnis', 150)->nullable();
            $table->string('instagram', 100)->nullable();
            $table->unsignedSmallInteger('radius_layanan_km')->default(25);
            $table->string('nomor_nib', 30)->nullable();
            $table->string('file_nib', 255)->nullable();
            $table->json('galeri')->nullable();
            $table->json('jadwal_operasional')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_internal')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->text('alasan_suspend')->nullable();
            $table->softDeletes();
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->enum('status_verifikasi', ['draft', 'pending', 'approved', 'rejected', 'suspended'])
                ->default('pending')->change();
            $table->text('alamat_lengkap')->nullable()->change();
            $table->decimal('latitude', 10, 8)->nullable()->change();
            $table->decimal('longitude', 11, 8)->nullable()->change();
        });

        // Data lama: jam_operasional teks ("08:00 - 23:00 WIB") -> jadwal JSON per hari; usaha approved dianggap terverifikasi.
        foreach (DB::table('businesses')->select('id', 'jam_operasional', 'status_verifikasi', 'updated_at')->get() as $row) {
            $update = [];

            if (preg_match('/(\d{1,2})[:.](\d{2})\s*-\s*(\d{1,2})[:.](\d{2})/', (string) $row->jam_operasional, $m)) {
                $buka = sprintf('%02d:%02d', $m[1], $m[2]);
                $tutup = sprintf('%02d:%02d', $m[3], $m[4]);
                $jadwal = [];
                foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'] as $hari) {
                    $jadwal[$hari] = ['buka' => $buka, 'tutup' => $tutup];
                }
                $update['jadwal_operasional'] = json_encode($jadwal);
            }

            if ($row->status_verifikasi === 'approved') {
                $update['verified_at'] = $row->updated_at;
            }

            if ($update) {
                DB::table('businesses')->where('id', $row->id)->update($update);
            }
        }
    }

    public function down(): void
    {
        DB::table('businesses')->whereIn('status_verifikasi', ['draft', 'suspended'])->update(['status_verifikasi' => 'pending']);

        Schema::table('businesses', function (Blueprint $table) {
            $table->enum('status_verifikasi', ['pending', 'approved', 'rejected'])->default('pending')->change();
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropSoftDeletes();
            $table->dropColumn($this->kolomBaru);
        });
    }
};
