<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** SRS 6.1.a.7: angka, diawali 08 atau 62, 10 sampai 15 digit. Diperiksa sebelum nomornya diubah ke 62. */
class NomorWhatsapp implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($masalah = self::masalah($value)) {
            $fail($masalah);
        }
    }

    /** Nomor yang sudah tersimpan masih memenuhi aturan yang sama. */
    public static function sahTersimpan(?string $nomor): bool
    {
        return self::masalah(Phone::tampil($nomor)) === null;
    }

    private static function masalah(mixed $value): ?string
    {
        $nomor = is_string($value) ? Phone::rapikan($value) : '';

        return match (true) {
            ! preg_match('/^\d+$/', $nomor) => 'Nomor WhatsApp hanya boleh berisi angka. Contoh: 0812 3456 7890.',
            ! preg_match('/^(08|62)/', $nomor) => 'Nomor WhatsApp harus diawali 08 atau 62. Contoh: 0812 3456 7890.',
            strlen($nomor) < 10 || strlen($nomor) > 15 => 'Nomor WhatsApp harus 10 sampai 15 digit. Contoh: 0812 3456 7890.',
            default => null,
        };
    }
}
