<?php

namespace App\Support;

class Phone
{
    /**
     * Buang spasi, tanda hubung, dan "+" di depan. Nomor yang diawali 8 dianggap 62, karena formulir sudah menampilkan +62.
     * Karakter lain dibiarkan supaya ditolak saat validasi.
     */
    public static function rapikan(string $nomor): string
    {
        $nomor = preg_replace(['/[\s\-]+/u', '/^\+(?=62)/', '/^620(?=8)/'], ['', '', '62'], $nomor);

        return str_starts_with($nomor, '8') ? '62'.$nomor : $nomor;
    }

    /** Bentuk 08 untuk diisikan lagi ke formulir, kecuali jika hasilnya kurang dari 10 digit. */
    public static function tampil(?string $nomor): ?string
    {
        $lokal = '0'.substr((string) $nomor, 2);

        return str_starts_with((string) $nomor, '628') && strlen($lokal) >= 10 ? $lokal : $nomor;
    }

    /**
     * Normalisasi nomor Indonesia ke format 62xxxxxxxxxx.
     * "0812-3456-7890", "812 3456 7890", "+62 812...", "+62 0812..." -> "6281234567890"
     */
    public static function normalize(?string $nomor): ?string
    {
        if ($nomor === null || trim($nomor) === '') {
            return null;
        }

        $digit = preg_replace('/\D+/', '', self::rapikan($nomor));

        if (str_starts_with($digit, '0')) {
            return '62'.substr($digit, 1);
        }

        if (str_starts_with($digit, '8')) {
            return '62'.$digit;
        }

        return $digit;
    }
}
