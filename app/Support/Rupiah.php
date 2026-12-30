<?php

namespace App\Support;

class Rupiah
{
    /** Batas satu nilai rupiah yang boleh diketik. Muat di kolom decimal(12,2), yang maksimalnya 9.999.999.999. */
    public const MAKS = 999_999_999;

    public static function format(float|int|string|null $angka): string
    {
        return ($angka < 0 ? '-' : '').'Rp '.number_format(abs((float) $angka), 0, ',', '.');
    }
}
