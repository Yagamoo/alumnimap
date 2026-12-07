<?php

namespace App\Support;

use App\Models\AlumniProfile;
use App\Models\Business;

/**
 * Satu sumber angka statistik untuk landing, login, dan registrasi.
 * Mode diatur di config/amikom.php (AMIKOM_STAT_MODE=db|demo).
 */
class Statistik
{
    public static function ambil(): array
    {
        $cfg = config('amikom.statistik');

        if (($cfg['mode'] ?? 'db') === 'demo') {
            $usaha = (int) $cfg['demo']['usaha'];
            $provinsi = (int) $cfg['demo']['provinsi'];
            $alumni = (int) $cfg['demo']['alumni'];
        } else {
            $usaha = Business::approved()->count();
            $provinsi = Business::approved()->whereNotNull('provinsi')->distinct()->count('provinsi');
            $alumni = AlumniProfile::where('status_verifikasi', 'approved')->count();
        }

        return [
            'usaha' => $usaha,
            'provinsi' => $provinsi,
            'alumni' => $alumni,
            'usaha_label' => self::angka($usaha).'+',
            'alumni_label' => self::angka($alumni).'+',
            'nilai_sinergi' => $cfg['nilai_sinergi'],
            'kepuasan' => $cfg['kepuasan'],
        ];
    }

    public static function angka(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}
