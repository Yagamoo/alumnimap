<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Lengkapi bentuk_usaha pada usaha contoh dari seeder. Dicocokkan lewat nama dan NIM pemilik, hanya yang masih kosong. */
return new class extends Migration
{
    /** [nama usaha, NIM pemilik, bentuk usaha] */
    private const CONTOH = [
        ['Kopi Ringroad Amikom', '26.22.2589', 'Mikro'],
        ['Cindaga Digital Studio', '26.22.2589', 'CV'],
        ['PixelCraft Digital Labs', '17.11.1402', 'PT'],
        ['Seduh Karsa Roastery', '18.12.1010', 'CV'],
        ['Mataram Motion Studios', '15.01.0771', 'CV'],
        ['Graha Citra Kreasi', '19.11.3150', 'CV'],
        ['Arunika Legal & Tax', '17.11.1402', 'Firma'],
        ['Kelas Kode Nusantara', '18.12.1010', 'PT'],
        ['Dapur Lawang Katering', '15.01.0771', 'Mikro'],
        ['Sinar Cetak Packaging', '19.11.3150', 'Mikro'],
    ];

    public function up(): void
    {
        foreach (self::CONTOH as [$nama, $nim, $bentuk]) {
            DB::table('businesses')
                ->where('nama_usaha', $nama)
                ->whereNull('bentuk_usaha')
                ->whereIn('alumni_id', DB::table('alumni_profiles')->select('id')->where('nim', $nim))
                ->update(['bentuk_usaha' => $bentuk]);
        }
    }

    /** Tidak dikembalikan: hanya melengkapi data contoh. */
    public function down(): void
    {
        //
    }
};
