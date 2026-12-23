<?php

namespace App\Http\Requests\Portal;

use App\Models\Business;
use App\Models\PromoVoucher;
use App\Support\Rupiah;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VoucherRequest extends FormRequest
{
    public const FORMAT_WAKTU = 'Y-m-d\TH:i';

    private const MAKS_KUOTA = 1_000_000;

    public function authorize(): Response
    {
        return Gate::inspect('kelolaKatalog', $this->usaha());
    }

    private function usaha(): Business
    {
        return $this->route('business') ?? $this->route('voucher')->business ?? abort(404);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode_promo'))) {
            $this->merge(['kode_promo' => Str::upper(trim($this->input('kode_promo')))]);
        }
    }

    public function rules(): array
    {
        /** @var ?PromoVoucher $voucher */
        $voucher = $this->route('voucher');
        $persen = $this->input('tipe_diskon') === 'persentase';

        return [
            'kode_promo' => ['bail', 'required', 'string', 'regex:/\A[A-Z0-9]{4,20}\z/', Rule::unique('promo_vouchers', 'kode_promo')->ignore($voucher)],
            'deskripsi_promo' => ['nullable', 'string', 'max:500'],
            'tipe_diskon' => ['required', 'in:persentase,nominal'],
            'nilai_diskon' => ['bail', 'required', 'integer', $persen ? 'between:1,100' : 'between:1000,'.Rupiah::MAKS],
            'maks_potongan' => ['bail', 'nullable', ...($persen ? [] : ['prohibited']), 'integer', 'between:1,'.Rupiah::MAKS],
            'min_pembelian' => ['bail', 'nullable', 'integer', 'between:0,'.Rupiah::MAKS],
            'kuota_penggunaan' => ['bail', 'required', 'integer', 'min:'.max(1, $voucher?->jumlah_terpakai ?? 0), 'max:'.self::MAKS_KUOTA],
            'tanggal_mulai' => ['bail', 'required', 'date_format:'.self::FORMAT_WAKTU],
            'tanggal_berakhir' => ['bail', 'required', 'date_format:'.self::FORMAT_WAKTU, 'after:tanggal_mulai'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** Nilai siap simpan. jumlah_terpakai sengaja tidak pernah ikut. */
    public function isian(): array
    {
        return [
            ...$this->safe()->except(['min_pembelian', 'maks_potongan']),
            'min_pembelian' => $this->validated('min_pembelian') ?? 0,
            'maks_potongan' => $this->validated('maks_potongan'),
        ];
    }

    public function messages(): array
    {
        $terpakai = $this->route('voucher')?->jumlah_terpakai ?? 0;
        $maks = Rupiah::format(Rupiah::MAKS);

        return [
            'kode_promo.required' => 'Kode voucher wajib diisi.',
            'kode_promo.regex' => 'Kode voucher harus 4–20 karakter, hanya huruf dan angka tanpa spasi.',
            'kode_promo.unique' => 'Kode voucher ini sudah dipakai. Pilih kode lain.',
            'deskripsi_promo.max' => 'Deskripsi maksimal 500 karakter.',
            'tipe_diskon.required' => 'Tipe diskon wajib dipilih.',
            'tipe_diskon.in' => 'Tipe diskon tidak valid.',
            'nilai_diskon.required' => 'Nilai diskon wajib diisi.',
            'nilai_diskon.integer' => 'Nilai diskon harus bilangan bulat tanpa titik atau koma.',
            'nilai_diskon.between' => $this->input('tipe_diskon') === 'persentase'
                ? 'Diskon persentase harus antara 1 dan 100.' : "Diskon nominal harus antara Rp 1.000 dan {$maks}.",
            'maks_potongan.prohibited' => 'Maksimal potongan hanya untuk diskon persentase.',
            'maks_potongan.integer' => 'Maksimal potongan harus bilangan bulat tanpa titik atau koma.',
            'maks_potongan.between' => "Maksimal potongan harus antara Rp 1 dan {$maks}. Kosongkan jika tanpa batas.",
            'min_pembelian.integer' => 'Minimal pembelian harus bilangan bulat tanpa titik atau koma.',
            'min_pembelian.between' => "Minimal pembelian harus antara Rp 0 dan {$maks}.",
            'kuota_penggunaan.required' => 'Kuota wajib diisi.',
            'kuota_penggunaan.integer' => 'Kuota harus bilangan bulat.',
            'kuota_penggunaan.min' => $terpakai > 1 ? "Kuota tidak boleh kurang dari {$terpakai}, yaitu jumlah yang sudah terpakai." : 'Kuota minimal 1.',
            'kuota_penggunaan.max' => 'Kuota maksimal 1.000.000.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai tidak valid.',
            'tanggal_berakhir.required' => 'Tanggal berakhir wajib diisi.',
            'tanggal_berakhir.date_format' => 'Format tanggal berakhir tidak valid.',
            'tanggal_berakhir.after' => 'Tanggal berakhir harus setelah tanggal mulai.',
            'is_active.required' => 'Status voucher wajib dipilih.',
            'is_active.boolean' => 'Status voucher tidak valid.',
        ];
    }
}
