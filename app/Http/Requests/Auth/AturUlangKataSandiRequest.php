<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;
use Illuminate\Support\ViewErrorBag;

class AturUlangKataSandiRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $token = $this->input('token');
        $this->merge(['email' => $this->emailRapi(), 'token' => is_string($token) ? $token : '']);
    }

    /** Email dan token tidak divalidasi di sini. Yang salah berakhir di pesan "tidak berlaku" yang sama. */
    public function rules(): array
    {
        return ['password' => $this->aturanPassword()];
    }

    public function messages(): array
    {
        return $this->pesanUmum();
    }

    public function attributes(): array
    {
        return ['password' => 'kata sandi'];
    }

    /** Formulirnya langsung ditampilkan lagi, bukan lewat redirect, supaya token tidak disimpan di sesi. */
    public function tampilkanLagi(Validator $validator, int $status = 422): Response
    {
        view()->share('errors', (new ViewErrorBag)->put('default', $validator->errors())); // dibagikan, karena komponen form membacanya dari sana

        return response()->view('auth.atur-ulang-kata-sandi', [
            'email' => $this->input('email'), 'token' => $this->input('token'), 'gagal' => false,
        ], $status);
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException($this->tampilkanLagi($validator));
    }
}
