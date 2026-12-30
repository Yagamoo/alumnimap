<?php

namespace App\Http\Requests;

use App\Http\Requests\Auth\PesanValidasi;
use App\Rules\NomorWhatsapp;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    use MengubahNomor, PesanValidasi;

    public function authorize(): bool
    {
        return true; // peran diperiksa di rute
    }

    protected function prepareForValidation(): void
    {
        // Browser mengirim baris baru sebagai dua karakter, padahal penghitung di form menghitung satu.
        foreach (['alamat_pengiriman', 'catatan_pembeli'] as $kolom) {
            if (is_string($this->input($kolom))) {
                $this->merge([$kolom => str_replace("\r\n", "\n", $this->input($kolom))]);
            }
        }
    }

    protected function kolomNomor(): string
    {
        return 'no_wa_pembeli';
    }

    public function rules(): array
    {
        return [
            'nama_pembeli' => $this->aturanNama(100),
            'no_wa_pembeli' => ['required', new NomorWhatsapp],
            'metode_penyerahan' => ['required', 'in:pickup,kurir'],
            'alamat_pengiriman' => ['exclude_unless:metode_penyerahan,kurir', 'required', 'string', 'min:10', 'max:500'],
            'catatan_pembeli' => ['nullable', 'string', 'max:500'],
            'kode_promo' => ['nullable', 'string', 'max:50'],
            'sidik' => ['required', 'string'],
            'kunci' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        $muatUlang = 'Data halaman tidak lengkap. Muat ulang halaman checkout.';

        return array_merge($this->pesanUmum(), [
            'nama_pembeli.regex' => $this->pesanNama(),
            'metode_penyerahan.required' => 'Pilih cara penyerahan.',
            'alamat_pengiriman.required' => 'Alamat pengiriman wajib diisi untuk pengiriman kurir.',
            'alamat_pengiriman.min' => 'Alamat pengiriman minimal 10 karakter.',
            'sidik.required' => $muatUlang, 'sidik.string' => $muatUlang, 'kunci.required' => $muatUlang, 'kunci.uuid' => $muatUlang,
        ]);
    }

    public function attributes(): array
    {
        return [
            'nama_pembeli' => 'nama pembeli', 'no_wa_pembeli' => 'nomor WhatsApp', 'metode_penyerahan' => 'cara penyerahan',
            'alamat_pengiriman' => 'alamat pengiriman', 'catatan_pembeli' => 'catatan', 'kode_promo' => 'kode voucher',
        ];
    }
}
