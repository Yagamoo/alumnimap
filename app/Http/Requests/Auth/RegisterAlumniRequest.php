<?php

namespace App\Http\Requests\Auth;

use App\Support\Telepon;
use Illuminate\Foundation\Http\FormRequest;

class RegisterAlumniRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    /** "S1|Informatika" → jenjang + prodi; no. WA dinormalisasi ke 62xxxxxxxxxx. */
    protected function prepareForValidation(): void
    {
        [$jenjang, $prodi] = array_pad(explode('|', (string) $this->input('program'), 2), 2, null);

        $this->merge([
            'jenjang' => $jenjang,
            'prodi' => $prodi,
            'no_wa' => Telepon::normalisasi($this->input('no_wa')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'nim' => trim((string) $this->input('nim')),
            'nama_lengkap' => trim((string) $this->input('nama_lengkap')),
        ]);
    }

    public function rules(): array
    {
        $sekarang = now()->year;
        $awal = (int) config('amikom.tahun_awal');

        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'no_wa' => ['required', 'regex:/^628\d{7,12}$/'],
            'password' => ['required', 'string', 'min:8', 'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/\d/', 'confirmed'],
            'nim' => ['required', 'regex:/^\d{2}\.\d{2}\.\d{4}$/', 'unique:alumni_profiles,nim'],
            'program' => ['required', function (string $attribute, mixed $value, \Closure $fail) {
                $daftar = config('amikom.program_studi')[$this->input('jenjang')] ?? [];
                if (! array_key_exists((string) $this->input('prodi'), $daftar)) {
                    $fail('Jenjang & program studi tidak valid.');
                }
            }],
            'tahun_masuk' => ['required', 'integer', "between:$awal,$sekarang"],
            'tahun_lulus' => ['required', 'integer', 'gte:tahun_masuk', "max:$sekarang"],
            'file_ijazah' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'setuju' => ['accepted'],
        ];
    }
}
