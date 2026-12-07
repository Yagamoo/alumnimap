<?php

namespace App\Http\Requests\Auth;

use App\Support\Telepon;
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
            'nama' => trim((string) $this->input('nama')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'no_telp' => Telepon::normalisasi($this->input('no_telp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'no_telp' => ['nullable', 'regex:/^628\d{7,12}$/'],
            'gender' => ['nullable', 'in:L,P'],
            'password' => ['required', 'string', 'min:8', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/\d/', 'confirmed'],
            'setuju' => ['accepted'],
        ];
    }
}
