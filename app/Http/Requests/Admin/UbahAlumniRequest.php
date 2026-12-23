<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Auth\RegisterAlumniRequest;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** Admin mengubah data alumni dengan aturan registrasi, tanpa kata sandi, ijazah, dan persetujuan. */
class UbahAlumniRequest extends RegisterAlumniRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        /** @var User $akun */
        $akun = $this->route('user');

        return [
            ...Arr::except(parent::rules(), ['password', 'ijazah', 'setuju']),
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($akun->id)],
            'nim' => [
                'required', 'string', 'max:20', 'regex:/^\d{2}\.\d{2}\.\d{4}$/',
                Rule::unique('alumni_profiles', 'nim')->ignore($akun->alumniProfile?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'email.unique' => 'Email ini sudah dipakai akun lain, termasuk akun yang sudah dihapus.',
            'nim.unique' => 'NIM ini sudah dipakai akun lain, termasuk akun yang sudah dihapus.',
        ];
    }
}
