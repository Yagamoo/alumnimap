<?php

namespace App\Support;

class Telepon
{
    /** "0812-3456-7890", "812 3456 7890", "+62812..." → "6281234567890". Kosong → null. */
    public static function normalisasi(?string $nomor): ?string
    {
        $digit = preg_replace('/\D+/', '', (string) $nomor);

        if ($digit === '') {
            return null;
        }
        if (str_starts_with($digit, '62')) {
            return $digit;
        }
        if (str_starts_with($digit, '0')) {
            return '62'.substr($digit, 1);
        }

        return '62'.$digit;
    }
}
