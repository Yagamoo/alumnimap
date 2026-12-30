<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;

/** Email yang sah dan domainnya lengkap, seperti nama@domain.com. "nama@domain" ditolak. */
class EmailLengkap implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $sah = is_string($value) && Validator::make(['email' => $value], ['email' => 'email'])->passes()
            && preg_match('/@(?:[\p{L}\p{N}](?:[\p{L}\p{N}-]*[\p{L}\p{N}])?\.)+[\p{L}][\p{L}\p{N}-]*[\p{L}\p{N}]$/u', $value);

        if (! $sah) {
            $fail('Format :attribute tidak valid. Contoh: nama@domain.com.');
        }
    }
}
