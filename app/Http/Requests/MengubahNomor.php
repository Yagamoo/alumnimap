<?php

namespace App\Http\Requests;

use App\Support\Phone;

/**
 * Mengubah nomor WhatsApp ke bentuk 62 setelah semua isian lolos. Isian asli dibiarkan,
 * supaya formulir yang ditampilkan lagi memuat nomor seperti yang diketik pengguna.
 */
trait MengubahNomor
{
    abstract protected function kolomNomor(): string;

    protected function passedValidation(): void
    {
        $kolom = $this->kolomNomor();
        $this->getValidatorInstance()->setValue($kolom, Phone::normalize($this->input($kolom)));
    }
}
