<?php

namespace App\Http\Requests\Auth;

/** Pesan validasi berbahasa Indonesia yang dipakai bersama form auth. */
trait PesanValidasi
{
    protected function pesanUmum(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'email' => 'Format :attribute tidak valid.',
            'unique' => ':Attribute sudah terdaftar.',
            'max' => ':Attribute maksimal :max karakter.',
            'in' => ':Attribute tidak valid.',
            'integer' => ':Attribute harus berupa angka.',
            'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'accepted' => 'Anda harus menyetujui pernyataan ini.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.regex' => 'Kata sandi harus memuat huruf besar, huruf kecil, dan angka.',
        ];
    }

    /** Aturan kata sandi: min 8, huruf besar, huruf kecil, angka. */
    protected function aturanPassword(): array
    {
        return ['required', 'string', 'min:8', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/\d/', 'confirmed'];
    }
}
