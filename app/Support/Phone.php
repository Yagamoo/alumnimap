<?php

namespace App\Support;

class Phone
{
    /**
     * Normalisasi nomor Indonesia ke format 62xxxxxxxxxx.
     * "0812-3456-7890", "812 3456 7890", "+62 812..." -> "6281234567890"
     */
    public static function normalize(?string $nomor): ?string
    {
        if ($nomor === null || trim($nomor) === '') {
            return null;
        }

        $digit = preg_replace('/\D+/', '', $nomor);

        if (str_starts_with($digit, '0')) {
            return '62'.substr($digit, 1);
        }

        if (str_starts_with($digit, '8')) {
            return '62'.$digit;
        }

        return $digit;
    }
}
