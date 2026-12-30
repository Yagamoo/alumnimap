<?php

namespace App\Http\Requests\Portal;

use App\Models\PencairanDana;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Pengajuan pencairan dana. Nomor rekening dan kata sandi tidak pernah disimpan di sesi (lihat bootstrap/app.php). */
class PencairanRequest extends FormRequest
{
    private const MAKS_GAGAL = 5;

    private const DETIK_KUNCI = 15 * 60;

    public function authorize(): bool
    {
        return $this->user()->can('cairkan', $this->route('business'));
    }

    public function rules(): array
    {
        $baru = Rule::excludeIf($this->filled('rekening_dari'));

        return [
            'jumlah' => ['required', 'integer', 'min:1', 'max:99999999999'],
            'rekening_dari' => ['nullable', 'integer'],
            'nama_bank' => [$baru, 'required', 'string', Rule::in([...array_merge(...array_values(config('pencairan.bank'))), 'Lainnya'])],
            'bank_lain' => [$baru, 'exclude_unless:nama_bank,Lainnya', 'required', 'string', 'max:100', 'not_regex:/\d{5}/'],
            'nomor_rekening' => [$baru, 'required', 'string', 'regex:/^\d{5,30}$/D'],
            'nama_pemilik' => [$baru, 'required', 'string', 'min:2', 'max:150', 'not_regex:/\d/'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah.*' => 'Jumlah pencairan harus berupa rupiah bulat, tanpa titik atau koma.',
            'nama_bank.*' => 'Pilih bank atau dompet digital tujuan.',
            'bank_lain.*' => 'Tulis nama bank atau dompet digitalnya, tanpa nomor rekening.',
            'nomor_rekening.*' => 'Nomor rekening harus 5 sampai 30 digit dan hanya boleh berisi angka.',
            'nama_pemilik.*' => 'Nama pemilik rekening wajib diisi, tanpa angka.',
            'password.*' => 'Kata sandi wajib diisi.',
        ];
    }

    /** @return callable[] kata sandi baru diperiksa jika isian lainnya sudah benar */
    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isEmpty() && $this->filled('rekening_dari') && ! $this->rekeningLama()) {
                $v->errors()->add('rekening_dari', 'Rekening terakhir tidak bisa dipakai. Isi rekening tujuan yang baru.');
            }
            if ($v->errors()->isEmpty() && $galat = $this->galatKataSandi($this->user())) {
                $v->errors()->add('password', $galat);
            }
        }];
    }

    /** @return array{jumlah: int, nama_bank: string, nomor_rekening: string, nama_pemilik: string} */
    public function isian(): array
    {
        $jumlah = (int) $this->validated('jumlah');
        if ($lama = $this->rekeningLama()) {
            return ['jumlah' => $jumlah, 'nama_bank' => $lama->nama_bank, 'nomor_rekening' => $lama->nomor_rekening, 'nama_pemilik' => $lama->nama_pemilik];
        }

        return [
            'jumlah' => $jumlah, 'nama_bank' => $this->validated('bank_lain') ?? $this->validated('nama_bank'),
            'nomor_rekening' => $this->validated('nomor_rekening'), 'nama_pemilik' => $this->validated('nama_pemilik'),
        ];
    }

    /** Hanya rekening yang pernah dipakai usaha ini sendiri. */
    private function rekeningLama(): ?PencairanDana
    {
        $lama = $this->filled('rekening_dari')
            ? PencairanDana::where('business_id', $this->route('business')->id)->find($this->integer('rekening_dari')) : null;

        return $lama?->nomorTerbaca() === null ? null : $lama;
    }

    /** Percobaan dicatat sebelum kata sandi diperiksa, supaya kiriman bersamaan tidak melewati batasnya. */
    private function galatKataSandi(User $user): ?string
    {
        $kunci = "pencairan-sandi:{$user->id}";
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_GAGAL)) {
            return 'Terlalu banyak kata sandi salah. Coba lagi dalam '.max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60)).' menit.';
        }
        RateLimiter::hit($kunci, self::DETIK_KUNCI);
        if (! Hash::check($this->input('password'), $user->password)) {
            return 'Kata sandi tidak sesuai.';
        }
        RateLimiter::clear($kunci);

        return null;
    }
}
