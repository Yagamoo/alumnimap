<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\MengubahNomor;
use App\Rules\NomorWhatsapp;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class RegisterAlumniRequest extends FormRequest
{
    use MengubahNomor, PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Dropdown "S1 - Informatika (Fakultas Ilmu Komputer)" mengirim "S1|Informatika",
     * lalu dipecah menjadi jenjang dan prodi.
     */
    protected function prepareForValidation(): void
    {
        [$jenjang, $prodi] = array_pad(explode('|', (string) $this->input('program_studi'), 2), 2, null);

        $this->merge([
            'jenjang' => $jenjang ?: null,
            'prodi' => $prodi ?: null,
            'email' => $this->emailRapi(),
            'nim' => trim((string) $this->input('nim')),
        ]);
    }

    protected function kolomNomor(): string
    {
        return 'no_wa';
    }

    public function rules(): array
    {
        $tahunIni = (int) date('Y');

        return [
            'nama_lengkap' => $this->aturanNama(),
            'email' => [...$this->aturanEmail(), 'unique:users,email'],
            'no_wa' => ['required', new NomorWhatsapp],
            'password' => $this->aturanPassword(),

            'nim' => ['required', 'string', 'max:20', 'regex:/^\d{2}\.\d{2}\.\d{4}$/', 'unique:alumni_profiles,nim'],
            'program_studi' => ['required', function (string $attr, mixed $value, Closure $fail) {
                if (! config("amikom.program_studi.{$this->input('jenjang')}.{$this->input('prodi')}")) {
                    $fail('Pilih jenjang & program studi dari daftar.');
                }
            }],
            'jenjang' => ['required', 'string', 'max:10'],
            'prodi' => ['required', 'string', 'max:100'],
            'tahun_masuk' => ['required', 'integer', 'between:1994,'.$tahunIni],
            'tahun_lulus' => ['required', 'integer', 'gte:tahun_masuk', 'max:'.$tahunIni],

            'ijazah' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'setuju' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanUmum(), [
            'nama_lengkap.regex' => $this->pesanNama(),
            'nim.regex' => 'Format NIM harus seperti 17.11.1402.',
            'nim.unique' => $this->pesanNimTerpakai(),
            'email.unique' => $this->pesanEmailTerpakai(),
            'tahun_masuk.between' => 'Tahun masuk tidak valid.',
            'tahun_lulus.gte' => 'Tahun lulus tidak boleh sebelum tahun masuk.',
            'tahun_lulus.max' => 'Tahun lulus tidak boleh melebihi tahun ini.',
            'ijazah.required' => 'Berkas ijazah/SKL wajib diunggah.',
            'ijazah.mimes' => 'Berkas harus berformat PDF, JPG, atau PNG.',
            'ijazah.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap',
            'no_wa' => 'nomor WhatsApp',
            'password' => 'kata sandi',
            'nim' => 'NIM',
            'program_studi' => 'jenjang & program studi',
            'tahun_masuk' => 'tahun masuk',
            'tahun_lulus' => 'tahun lulus',
        ];
    }
}
