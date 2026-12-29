<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\MengubahNomor;
use App\Rules\NomorWhatsapp;
use Illuminate\Foundation\Http\FormRequest;

class RegisterMasyarakatRequest extends FormRequest
{
    use MengubahNomor, PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->emailRapi(),
        ]);
    }

    protected function kolomNomor(): string
    {
        return 'no_telp';
    }

    /** Kolom mengikuti tabel masyarakat: nama, no_telp, gender (L/P). */
    public function rules(): array
    {
        return [
            'nama' => $this->aturanNama(),
            'email' => [...$this->aturanEmail(), 'unique:users,email'],
            'no_telp' => ['required', new NomorWhatsapp],
            'gender' => ['required', 'in:L,P'],
            'password' => $this->aturanPassword(),
            'setuju' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanUmum(), [
            'nama.regex' => $this->pesanNama(),
            'email.unique' => $this->pesanEmailTerpakai(),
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
