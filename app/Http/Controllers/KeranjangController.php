<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Checkout;
use App\Support\PembatalanPesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public function index(Request $request): View
    {
        $items = Checkout::isi($request->user());
        if ($items->isNotEmpty() && PembatalanPesanan::akhiriYangLewat($items->first()->product->business_id)) {
            $items = Checkout::isi($request->user()); // stok baru saja kembali
        }

        return view('keranjang.index', [
            'items' => $items,
            'usaha' => $items->first()?->product->business,
            'subtotal' => $items->sum->subtotal(),
            'penghalang' => Checkout::penghalang($items),
        ]);
    }

    public function tambah(Request $request, Product $product): RedirectResponse
    {
        $jumlah = $this->jumlah($request);
        $user = $request->user();

        if ($user->alumniProfile && $product->business?->alumni_id === $user->alumniProfile->id) {
            return back()->with('error', 'Anda tidak bisa membeli dari usaha milik sendiri.');
        }
        PembatalanPesanan::akhiriYangLewat($product->business_id);

        [$jenis, $isi] = DB::transaction(function () use ($request, $user, $product, $jumlah) {
            // Perubahan keranjang satu pembeli diproses bergantian, supaya tidak pernah berisi dua usaha.
            User::whereKey($user->id)->lockForUpdate()->first();

            $item = CartItem::firstOrNew(['user_id' => $user->id, 'product_id' => $product->id], ['jumlah' => 0]);
            $sudahAda = $item->jumlah;
            $item->jumlah += $jumlah;
            $item->setRelation('product', $product->refresh());
            if ($masalah = $item->masalah()) {
                return ['error', "{$product->nama_produk} tidak bisa ditambahkan. {$masalah}".($sudahAda ? " Di keranjang Anda sudah ada {$sudahAda}." : '')];
            }

            $lain = CartItem::with('product')->where('user_id', $user->id)
                ->whereHas('product', fn ($q) => $q->where('business_id', '!=', $product->business_id))->get();
            if ($lain->isNotEmpty() && ! $request->boolean('ganti')) {
                return ['konfirmasi_ganti', [
                    'produk_id' => $product->id, 'nama_produk' => $product->nama_produk, 'jumlah' => $jumlah,
                    'usaha_baru' => $product->business->nama_usaha,
                    'usaha_lama' => $lain->first()->product->business?->nama_usaha ?? 'usaha lain',
                ]];
            }

            CartItem::whereKey($lain->modelKeys())->delete();
            $item->save();

            return ['success', "{$product->nama_produk} masuk ke keranjang."];
        }, 5);

        return back()->with($jenis, $isi);
    }

    public function ubah(Request $request, CartItem $item): RedirectResponse
    {
        $this->izinkan($request, $item);
        $item->jumlah = $this->jumlah($request);

        if ($masalah = $item->masalah()) {
            return back()->with('error', "Jumlah {$item->product->nama_produk} tidak diubah. {$masalah}");
        }
        $item->save();

        return back()->with('success', 'Jumlah barang diperbarui.');
    }

    public function hapus(Request $request, CartItem $item): RedirectResponse
    {
        $this->izinkan($request, $item);
        $item->delete();

        return back()->with('success', 'Barang dihapus dari keranjang.');
    }

    public function kosongkan(Request $request): RedirectResponse
    {
        $request->user()->cartItems()->delete();

        return back()->with('success', 'Keranjang dikosongkan.');
    }

    private function izinkan(Request $request, CartItem $item): void
    {
        abort_unless($item->user_id === $request->user()->id, 403);
    }

    private function jumlah(Request $request): int
    {
        $pesan = 'Jumlah harus bilangan bulat minimal 1.';

        return (int) $request->validate(
            ['jumlah' => ['bail', 'required', 'integer', 'between:1,1000000']],
            ['jumlah.required' => $pesan, 'jumlah.integer' => $pesan, 'jumlah.between' => 'Jumlah harus antara 1 dan 1.000.000.'],
        )['jumlah'];
    }
}
