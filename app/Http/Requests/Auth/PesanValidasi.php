<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\EmailLengkap;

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
            'password.regex' => 'Kata sandi harus memuat huruf besar, huruf kecil, angka, dan karakter khusus (misalnya @, #, $, !).',
        ];
    }

    /** Email disimpan dan dicari dalam huruf kecil tanpa spasi di tepi. */
    protected function emailRapi(): string
    {
        $email = $this->input('email');

        return is_string($email) ? strtolower(trim($email)) : '';
    }

    /** SRS 6.1.a.1: domain harus lengkap, seperti nama@domain.com. */
    protected function aturanEmail(): array
    {
        return ['bail', 'required', new EmailLengkap, 'max:255'];
    }

    /** Aturan kata sandi: 8-64 karakter, huruf besar, huruf kecil, angka, karakter khusus. */
    protected function aturanPassword(): array
    {
        return [
            'required', 'string', 'min:8', 'max:64',
            'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/\d/', 'regex:/[^\p{L}\p{N}\s]/u', 'confirmed',
        ];
    }

    /** Nama orang: huruf, spasi, titik, koma, apostrof, tanda hubung (gelar seperti "S.Kom." diterima). */
    protected function aturanNama(int $maks = 150): array
    {
        return ['required', 'string', "max:{$maks}", "regex:/^(?=.*\p{L})[\p{L}\p{M} .,'’\-]+$/u"];
    }

    /** Email dan NIM akun terhapus tetap terpakai, jadi pendaftar diarahkan ke admin. */
    protected function pesanEmailTerpakai(): string
    {
        return User::onlyTrashed()->where('email', (string) $this->input('email'))->exists()
            ? 'Email ini milik akun yang sudah dihapus. Silakan hubungi admin DAK.'
            : 'Email ini sudah terdaftar. Silakan masuk.';
    }

    protected function pesanNimTerpakai(): string
    {
        return User::onlyTrashed()->whereRelation('alumniProfile', 'nim', (string) $this->input('nim'))->exists()
            ? 'NIM ini milik akun yang sudah dihapus. Silakan hubungi admin DAK.'
            : 'NIM ini sudah terdaftar. Silakan masuk.';
    }

    protected function pesanNama(): string
    {
        return 'Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung.';
    }
}
