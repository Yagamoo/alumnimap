<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** wa.me hanya menerima format internasional: 0812... menjadi 62812... Nomor lain tidak disentuh. */
return new class extends Migration
{
    private const KOLOM = [
        'alumni_profiles' => 'no_wa',
        'masyarakat' => 'no_telp',
        'businesses' => 'kontak_bisnis',
        'orders' => 'no_wa_pembeli',
    ];

    public function up(): void
    {
        foreach (self::KOLOM as $tabel => $kolom) {
            foreach (DB::table($tabel)->where($kolom, 'like', '08%')->pluck($kolom, 'id') as $id => $nomor) {
                DB::table($tabel)->where('id', $id)->update([$kolom => '62'.substr($nomor, 1)]);
            }
        }
    }

    /** Tidak dikembalikan: nomor yang semula 08 tidak bisa dibedakan dari nomor yang memang 62. */
    public function down(): void
    {
        //
    }
};
