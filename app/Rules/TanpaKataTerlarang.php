<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Tolak teks yang memuat kata di config('amikom.kata_terlarang'), hanya jika cocok sebagai kata utuh. */
class TanpaKataTerlarang implements ValidationRule
{
    public function __construct(private string $sebutan = 'Komentar') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $kata = array_map(fn (string $k) => preg_quote($k, '/'), config('amikom.kata_terlarang', []));

        if ($kata && preg_match('/(?<![\p{L}\p{N}])(?:'.implode('|', $kata).')(?![\p{L}\p{N}])/iu', (string) $value)) {
            $fail("{$this->sebutan} memuat kata yang tidak diperbolehkan.");
        }
    }
}
