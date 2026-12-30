<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Product;

/** Satu sumber angka statistik untuk landing, login, dan registrasi. Hanya menghitung yang tampil untuk publik. */
class Statistik
{
    public static function ringkas(): array
    {
        return [
            'usaha' => Business::approved()->count(),
            'provinsi' => Business::approved()->whereNotNull('provinsi')->distinct()->count('provinsi'),
            'klaster' => Business::approved()->distinct()->count('category_id'),
            'produk' => Product::aktif()->whereHas('business', fn ($q) => $q->approved())->count(),
        ];
    }

    /** 1850 -> "1.850" */
    public static function format(int $angka): string
    {
        return number_format($angka, 0, ',', '.');
    }
}
