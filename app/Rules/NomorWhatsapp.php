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
        $nomor = is_string($value) ? Phone::rapikan($value) : '';

        if (! preg_match('/^\d+$/', $nomor)) {
            $fail('Nomor WhatsApp hanya boleh berisi angka. Contoh: 0812 3456 7890.');
        } elseif (! preg_match('/^(08|62)/', $nomor)) {
            $fail('Nomor WhatsApp harus diawali 08 atau 62. Contoh: 0812 3456 7890.');
        } elseif (strlen($nomor) < 10 || strlen($nomor) > 15) {
            $fail('Nomor WhatsApp harus 10 sampai 15 digit. Contoh: 0812 3456 7890.');
        }
    }
}
