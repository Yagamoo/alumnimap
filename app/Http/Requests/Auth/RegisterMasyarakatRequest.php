<?php

namespace App\Http\Requests\Auth;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class RegisterMasyarakatRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'no_telp' => Phone::normalize($this->input('no_telp')),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /** Kolom mengikuti tabel masyarakat: nama, no_telp, gender (L/P). */
    public function rules(): array
    {
        return [
            'nama' => $this->aturanNama(),
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_telp' => ['required', 'regex:/^62\d{8,13}$/', 'max:20'],
            'gender' => ['required', 'in:L,P'],
            'password' => $this->aturanPassword(),
            'setuju' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanUmum(), [
            'nama.regex' => $this->pesanNama(),
            'no_telp.regex' => 'Nomor telepon tidak valid. Contoh: 0812 3456 7890.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'gender.required' => 'Pilih jenis kelamin.',
        ]);
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama lengkap',
            'no_telp' => 'nomor telepon',
            'gender' => 'jenis kelamin',
            'password' => 'kata sandi',
        ];
    }
}
