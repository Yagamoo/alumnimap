<?php

namespace App\Support;

use App\Models\AlumniProfile;
use App\Models\Business;

/** Satu sumber angka statistik untuk landing, login, dan registrasi. */
class Statistik
{
    public static function ringkas(): array
    {
        return [
            'usaha' => Business::approved()->count(),
            'provinsi' => Business::approved()->whereNotNull('provinsi')->distinct()->count('provinsi'),
            'alumni' => AlumniProfile::akunAda()->where('status_verifikasi', 'approved')->count(),
        ];
    }

    /** 1850 -> "1.850+", 7 -> "7" */
    public static function format(int $angka): string
    {
        $teks = number_format($angka, 0, ',', '.');

        return $angka >= 10 ? $teks.'+' : $teks;
    }
}
