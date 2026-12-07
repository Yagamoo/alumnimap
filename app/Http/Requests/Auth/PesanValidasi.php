<?php

namespace App\Http\Requests\Auth;

/** Pesan validasi berbahasa Indonesia yang dipakai bersama oleh form registrasi. */
trait PesanValidasi
{
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format :attribute tidak valid.',
            'unique' => ':attribute sudah terdaftar.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
            'integer' => ':attribute harus berupa angka.',
            'in' => ':attribute tidak valid.',
            'file' => ':attribute harus berupa berkas.',
            'mimes' => ':attribute harus berformat PDF, JPG, atau PNG.',
            'uploaded' => ':attribute gagal diunggah. Pastikan ukuran maksimal 5 MB.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.file' => 'Ukuran :attribute maksimal 5 MB.',
            'max.numeric' => ':attribute tidak boleh lebih dari :max.',
            'between.numeric' => ':attribute harus antara :min dan :max.',
            'gte.numeric' => ':attribute tidak boleh lebih awal dari tahun masuk.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.regex' => 'Kata sandi harus mengandung huruf besar, huruf kecil, dan angka.',
            'nim.regex' => 'Format NIM harus seperti 17.11.1402.',
            'no_wa.regex' => 'Nomor WhatsApp tidak valid (contoh: 812-3456-7890).',
            'no_telp.regex' => 'Nomor telepon tidak valid (contoh: 812-3456-7890).',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'Nama lengkap',
            'nama' => 'Nama lengkap',
            'email' => 'Email',
            'no_wa' => 'Nomor WhatsApp',
            'no_telp' => 'Nomor telepon',
            'gender' => 'Jenis kelamin',
            'password' => 'Kata sandi',
            'nim' => 'NIM',
            'program' => 'Jenjang & program studi',
            'tahun_masuk' => 'Tahun masuk',
            'tahun_lulus' => 'Tahun lulus',
            'file_ijazah' => 'Berkas ijazah',
            'setuju' => 'Persetujuan',
        ];
    }
}
