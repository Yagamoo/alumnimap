<?php

namespace App\Http\Requests\Portal;

use App\Models\Business;
use App\Models\Product;
use App\Support\Rupiah;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ProdukRequest extends FormRequest
{
    public const MAKS_STOK = 1_000_000;

    public function authorize(): Response
    {
        return Gate::inspect('kelolaKatalog', $this->usaha());
    }

    private function usaha(): Business
    {
        return $this->route('business') ?? $this->route('product')->business ?? abort(404);
    }

    public function rules(): array
    {
        $sisaFoto = Product::MAKS_FOTO - ($this->route('product')?->fotoProducts()->count() ?? 0);

        return [
            'nama_produk' => ['required', 'string', 'max:150', 'regex:/\A[\p{L}\p{M}\d ]+\z/u'],
            'deskripsi_produk' => ['nullable', 'string', 'max:2000'],
            'harga' => ['bail', 'required', 'integer', 'between:100,'.Rupiah::MAKS],
            'stock' => ['bail', 'required', 'integer', 'between:0,'.self::MAKS_STOK],
            // Stok saat form dibuka, untuk mengenali perubahan karena pesanan.
            'stock_awal' => $this->route('product') ? ['required', 'integer'] : ['exclude'],
            'is_active' => ['required', 'boolean'],
            'foto' => ['nullable', 'array', 'max:'.max(0, $sisaFoto)],
            'foto.*' => ['bail', 'file', 'mimes:jpg,jpeg,png', 'image', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'nama_produk.max' => 'Nama produk maksimal 150 karakter.',
            'nama_produk.regex' => 'Nama produk hanya boleh berisi huruf, angka, dan spasi.',
            'deskripsi_produk.max' => 'Deskripsi produk maksimal 2.000 karakter.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.integer' => 'Harga harus bilangan bulat tanpa titik atau koma, misalnya 25000.',
            'harga.between' => 'Harga harus antara Rp 100 dan '.Rupiah::format(Rupiah::MAKS).'.',
            'stock.required' => 'Stok wajib diisi.',
            'stock.integer' => 'Stok harus bilangan bulat.',
            'stock.between' => 'Stok harus antara 0 dan 1.000.000.',
            'stock_awal.required' => 'Data stok tidak lengkap. Muat ulang halaman ini.',
            'stock_awal.integer' => 'Data stok tidak valid. Muat ulang halaman ini.',
            'is_active.required' => 'Status produk wajib dipilih.',
            'is_active.boolean' => 'Status produk tidak valid.',
            'foto.array' => 'Foto produk tidak valid.',
            'foto.max' => 'Maksimal '.Product::MAKS_FOTO.' foto per produk, termasuk yang sudah tersimpan.',
            'foto.*.file' => 'Foto produk harus berupa berkas.',
            'foto.*.mimes' => 'Format foto harus jpg, jpeg, atau png.',
            'foto.*.image' => 'Foto produk harus berupa gambar.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
            'foto.*.uploaded' => 'Foto gagal diunggah. Ukuran setiap foto maksimal 2 MB.',
        ];
    }
}
