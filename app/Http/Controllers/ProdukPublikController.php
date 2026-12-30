<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\PembatalanPesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Detail produk untuk publik: use case Katalog Produk (SRS 4.2 dan 4.3.3). */
class ProdukPublikController extends Controller
{
    private const PRODUK_LAIN = 4;

    public function show(Request $request, Product $product, ?string $slug = null): View|RedirectResponse
    {
        abort_unless($product->bisaDibuka(), 404);
        if (($slug ?? '') !== Str::slug($product->nama_produk)) {
            return redirect()->to($product->url(), 301);
        }

        PembatalanPesanan::akhiriYangLewat($product->business_id); // stok yang tampil sudah termasuk pesanan kedaluwarsa
        $product->refresh()->load('fotoProducts');
        $user = $request->user();
        $usaha = $product->business->loadAvg('reviews', 'rating')->loadCount('reviews')->load('category');
        $pemilik = $user?->alumniProfile && $usaha->alumni_id === $user->alumniProfile->id;

        return view('produk.show', [
            'produk' => $product,
            'usaha' => $usaha,
            'pemilik' => $pemilik,
            'bolehBeli' => ! $pemilik && (! $user || $user->bisaBelanja()),
            'lain' => $usaha->products()->aktif()->with('fotoProducts')->whereKeyNot($product->id)
                ->orderByRaw('stock > 0 desc')->latest('id')->limit(self::PRODUK_LAIN)->get(),
        ]);
    }
}
