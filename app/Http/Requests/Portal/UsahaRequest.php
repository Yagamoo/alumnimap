<?php

namespace App\Http\Requests\Portal;

use App\Http\Requests\MengubahNomor;
use App\Models\Business;
use App\Rules\EmailLengkap;
use App\Rules\NomorWhatsapp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsahaRequest extends FormRequest
{
    use MengubahNomor;

    protected function kolomNomor(): string
    {
        return 'kontak_bisnis';
    }

    public function authorize(): bool
    {
        return $this->user()?->role === 'alumni';
    }

    public function ajukan(): bool
    {
        return $this->input('aksi') === 'ajukan';
    }

    /** Data wajib lengkap saat diajukan dan pada setiap penyimpanan usaha yang sudah tampil di peta. */
    protected function harusLengkap(): bool
    {
        return $this->ajukan() || $this->usaha()?->status_verifikasi === 'approved';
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
            'nomor_nib' => preg_replace('/\D+/', '', (string) $this->input('nomor_nib')) ?: null,
        ]);
    }

    /** Tempat kosong di galeri setelah foto yang dicentang dihapus. Tanpa ini, foto yang berlebih hilang tanpa pesan. */
    private function sisaGaleri(): int
    {
        $tetap = array_diff($this->usaha()?->galeri ?? [], array_filter((array) $this->input('hapus_galeri'), 'is_string'));

        return max(0, Business::MAKS_GALERI - count($tetap));
    }

    public function rules(): array
    {
        $wajib = $this->harusLengkap() ? 'required' : 'nullable';
        $ada = $this->usaha();
        $gambar = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048']; // SVG sengaja tidak diizinkan (risiko XSS)

        return [
            'aksi' => ['required', 'in:draft,ajukan'],
            // SRS 6.1.c.1: huruf, angka, spasi, dan tanda baca umum. Emoji serta < dan > ditolak.
            'nama_usaha' => ['required', 'string', 'min:3', 'max:150', 'regex:/^[\p{L}\p{M}\p{Nd} &.,\'’"“”\-–\/():!?+#@%]+$/u'],
            'bentuk_usaha' => [$wajib, Rule::in(array_keys(config('amikom.bentuk_usaha')))],
            'category_id' => ['required', 'exists:business_categories,id'],
            'tahun_berdiri' => ['nullable', 'integer', 'between:1990,'.date('Y')],
            'jumlah_karyawan' => ['nullable', Rule::in(array_keys(config('amikom.jumlah_karyawan')))],
            'slogan' => ['nullable', 'string', 'max:150'],
            'deskripsi' => [$wajib, 'nullable', 'string', 'min:30', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:8'],
            'tags.*' => ['string', 'max:30'],

            'logo' => ['nullable', 'file', ...$gambar],
            'foto_sampul' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:3072'],
            'galeri' => ['nullable', 'array', 'max:'.$this->sisaGaleri()],
            'galeri.*' => ['file', ...$gambar],
            'hapus_galeri' => ['nullable', 'array'],
            'hapus_galeri.*' => ['string'],

            'provinsi' => [$wajib, 'nullable', Rule::in(config('amikom.provinsi'))],
            'kota_kabupaten' => [$wajib, 'nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'digits:5'],
            'alamat_lengkap' => [$wajib, 'nullable', 'string', ...($this->harusLengkap() ? ['min:10'] : []), 'max:500'],
            // Koordinat dibatasi wilayah Indonesia
            'latitude' => [$wajib, 'nullable', 'numeric', 'between:-11,6'],
            'longitude' => [$wajib, 'nullable', 'numeric', 'between:95,141'],
            'radius_layanan_km' => ['nullable', 'integer', 'between:1,100'],

            'kontak_bisnis' => ['bail', $wajib, 'nullable', new NomorWhatsapp],
            'email_bisnis' => ['bail', 'nullable', new EmailLengkap, 'max:150'],
            'link_website_sosmed' => ['nullable', 'url', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],

            // NIB opsional, tetapi nomor dan berkasnya harus lengkap berpasangan.
            'nomor_nib' => [Rule::requiredIf($this->hasFile('file_nib')), 'nullable', 'digits:13'],
            'file_nib' => [
                $this->filled('nomor_nib') && ! $ada?->file_nib ? 'required' : 'nullable',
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
            'logo' => 'logo', 'foto_sampul' => 'foto sampul', 'galeri.*' => 'foto galeri', 'slogan' => 'slogan', 'tags.*' => 'tag layanan',
            'provinsi' => 'provinsi', 'kecamatan' => 'kecamatan', 'instagram' => 'username Instagram', 'kode_pos' => 'kode pos', 'radius_layanan_km' => 'radius layanan',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'category_id.required' => 'Klaster industri wajib dipilih.',
            'nomor_nib.required' => 'Nomor NIB wajib diisi jika berkas NIB diunggah.',
            'file_nib.required' => 'Berkas NIB wajib diunggah jika nomor NIB diisi.',
            'min' => ':Attribute minimal :min karakter.',
            // Aturan ukuran memakai larik per tipe data; kunci seperti "max.string" tidak dikenali Laravel.
            'max' => [
                'string' => ':Attribute maksimal :max karakter.',
                'array' => ':Attribute maksimal :max buah.',
                'file' => 'Ukuran :attribute maksimal :max KB.',
                'numeric' => ':Attribute maksimal :max.',
            ],
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'foto_sampul.max' => 'Ukuran foto sampul maksimal 3 MB.',
            'galeri.*.max' => 'Ukuran setiap foto galeri maksimal 2 MB.',
            'file_nib.max' => 'Ukuran berkas NIB maksimal 4 MB.',
            'uploaded' => ':Attribute gagal diunggah. Periksa ukuran berkasnya.',
            'file' => ':Attribute harus berupa berkas.',
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute harus berupa angka bulat.',
            'numeric' => ':Attribute harus berupa angka.',
            'in' => ':Attribute tidak valid.',
            'exists' => ':Attribute tidak ditemukan.',
            'date_format' => 'Format jam operasional harus JJ:MM.',
            'image' => ':Attribute harus berupa gambar.',
            'mimes' => 'Format :attribute harus :values.',
            'digits' => ':Attribute harus :digits digit angka.',
            'between' => ':Attribute harus antara :min dan :max.',
            'latitude.between' => ':Attribute di luar wilayah Indonesia.',
            'longitude.between' => ':Attribute di luar wilayah Indonesia.',
            'nama_usaha.regex' => 'Nama usaha hanya boleh berisi huruf, angka, spasi, dan tanda baca umum seperti & . , \' - / ( ).',
            'instagram.regex' => 'Username Instagram tidak valid.',
            'url' => 'Format :attribute tidak valid (awali dengan https://).',
            'galeri.max' => 'Galeri maksimal '.Business::MAKS_GALERI.' foto, termasuk yang sudah tersimpan.',
        ];
    }
}
