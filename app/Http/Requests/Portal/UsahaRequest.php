<?php

namespace App\Http\Requests\Portal;

use App\Models\Business;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsahaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'alumni';
    }

    public function ajukan(): bool
    {
        return $this->input('aksi') === 'ajukan';
    }

    /** Usaha yang sedang diedit (null saat tambah). */
    public function usaha(): ?Business
    {
        return $this->route('business');
    }

    protected function prepareForValidation(): void
    {
        $tags = $this->input('tags');
        if (is_string($tags)) {
            $tags = collect(preg_split('/[,\n]+/', $tags))
                ->map(fn ($t) => ltrim(trim($t), '#'))->filter()->unique()->take(8)->values()->all();
        }

        $jadwal = [];
        foreach (array_keys(config('amikom.hari')) as $h) {
            $j = $this->input("jadwal.$h", []);
            $jadwal[$h] = ! empty($j['aktif']) ? ['buka' => $j['buka'] ?? null, 'tutup' => $j['tutup'] ?? null, 'aktif' => 1] : ['aktif' => 0];
        }

        $this->merge([
            'tags' => $tags,
            'jadwal' => $jadwal,
            'kontak_bisnis' => Phone::normalize($this->input('kontak_bisnis')),
            'nomor_nib' => preg_replace('/\D+/', '', (string) $this->input('nomor_nib')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $wajib = $this->ajukan() ? 'required' : 'nullable';
        $ada = $this->usaha();
        $gambar = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048']; // SVG sengaja tidak diizinkan (risiko XSS)

        return [
            'aksi' => ['required', 'in:draft,ajukan'],
            'nama_usaha' => ['required', 'string', 'min:3', 'max:150'],
            'bentuk_usaha' => [$wajib, Rule::in(array_keys(config('amikom.bentuk_usaha')))],
            'category_id' => [$wajib, 'nullable', 'exists:business_categories,id'],
            'tahun_berdiri' => ['nullable', 'integer', 'between:1990,'.date('Y')],
            'jumlah_karyawan' => ['nullable', Rule::in(array_keys(config('amikom.jumlah_karyawan')))],
            'slogan' => ['nullable', 'string', 'max:150'],
            'deskripsi' => [$wajib, 'nullable', 'string', 'min:30', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:8'],
            'tags.*' => ['string', 'max:30'],

            'logo' => ['nullable', 'file', ...$gambar],
            'foto_sampul' => ['nullable', 'file', ...$gambar],
            'galeri' => ['nullable', 'array', 'max:4'],
            'galeri.*' => ['file', ...$gambar],
            'hapus_galeri' => ['nullable', 'array'],
            'hapus_galeri.*' => ['string'],

            'provinsi' => [$wajib, 'nullable', Rule::in(config('amikom.provinsi'))],
            'kota_kabupaten' => [$wajib, 'nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'digits:5'],
            'alamat_lengkap' => [$wajib, 'nullable', 'string', 'max:500'],
            // Koordinat dibatasi wilayah Indonesia
            'latitude' => [$wajib, 'nullable', 'numeric', 'between:-11,6'],
            'longitude' => [$wajib, 'nullable', 'numeric', 'between:95,141'],
            'radius_layanan_km' => ['nullable', 'integer', 'between:1,100'],

            'kontak_bisnis' => [$wajib, 'nullable', 'regex:/^62\d{8,13}$/'],
            'email_bisnis' => ['nullable', 'email', 'max:150'],
            'link_website_sosmed' => ['nullable', 'url', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],

            'nomor_nib' => [$wajib, 'nullable', 'digits:13'],
            'file_nib' => [
                $this->ajukan() && ! $ada?->file_nib ? 'required' : 'nullable',
                'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096',
            ],

            'jadwal' => ['array'],
            'jadwal.*.buka' => ['nullable', 'date_format:H:i'],
            'jadwal.*.tutup' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_usaha' => 'nama usaha', 'bentuk_usaha' => 'bentuk usaha', 'category_id' => 'klaster industri',
            'tahun_berdiri' => 'tahun berdiri', 'jumlah_karyawan' => 'jumlah karyawan', 'deskripsi' => 'deskripsi',
            'kota_kabupaten' => 'kota/kabupaten', 'alamat_lengkap' => 'alamat lengkap', 'latitude' => 'titik peta (latitude)',
            'longitude' => 'titik peta (longitude)', 'kontak_bisnis' => 'nomor WhatsApp bisnis', 'email_bisnis' => 'email bisnis',
            'link_website_sosmed' => 'tautan website', 'nomor_nib' => 'nomor NIB', 'file_nib' => 'berkas NIB',
            'foto_sampul' => 'foto sampul', 'kode_pos' => 'kode pos', 'radius_layanan_km' => 'radius layanan',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi untuk mengajukan verifikasi.',
            'nama_usaha.required' => 'Nama usaha wajib diisi.',
            'min' => ':Attribute minimal :min karakter.',
            'max.string' => ':Attribute maksimal :max karakter.',
            'max.file' => 'Ukuran :attribute maksimal :max KB.',
            'image' => ':Attribute harus berupa gambar.',
            'mimes' => 'Format :attribute harus :values.',
            'digits' => ':Attribute harus :digits digit angka.',
            'between.numeric' => ':Attribute di luar jangkauan wilayah Indonesia.',
            'kontak_bisnis.regex' => 'Nomor WhatsApp tidak valid.',
            'instagram.regex' => 'Username Instagram tidak valid.',
            'url' => 'Format :attribute tidak valid (awali dengan https://).',
            'email' => 'Format :attribute tidak valid.',
            'galeri.max' => 'Galeri maksimal 4 foto.',
        ];
    }
}
