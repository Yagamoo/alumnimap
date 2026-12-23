<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutGagal;
use App\Http\Requests\CheckoutRequest;
use App\Support\Checkout;
use App\Support\PembatalanPesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /** Kode voucher terakhir yang diketik pembeli. Selalu diperiksa ulang saat dipakai. */
    private const SESI_KODE = 'checkout.kode_promo';

    public function create(Request $request): View|RedirectResponse
    {
        $this->segarkanStok($request);
        $items = Checkout::isi($request->user());
        if ($penghalang = Checkout::penghalang($items)) {
            return redirect()->route('keranjang.index')->with('error', $penghalang);
        }
        $kode = $request->session()->get(self::SESI_KODE);

        return view('checkout.create', [
            'items' => $items,
            'usaha' => $items->first()->product->business,
            'ringkasan' => Checkout::ringkasan($items, $kode),
            'kode' => $kode,
            'kunci' => (string) Str::uuid(),
        ]);
    }

    /** Terapkan atau hapus voucher tanpa membuat pesanan. */
    public function hitung(Request $request): RedirectResponse
    {
        $this->simpanKode($request);

        return redirect()->route('checkout')->withInput();
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $this->segarkanStok($request);

        try {
            $order = Checkout::buat($request->user(), $request->validated());
        } catch (CheckoutGagal $e) {
            $this->simpanKode($request);

            return match ($e->jenis) {
                'keranjang' => redirect()->route('keranjang.index')->with('error', $e->getMessage()),
                'voucher' => redirect()->route('checkout')->withInput()->withErrors(['kode_promo' => $e->getMessage()]),
                'berubah' => redirect()->route('checkout')->withInput()->with('berubah', $e->getMessage()),
            };
        }
        $request->session()->forget(self::SESI_KODE);

        return redirect()->route('pesanan.show', $order)->with('success', "Pesanan {$order->order_number} berhasil dibuat.");
    }

    /** Pesanan orang lain yang lewat batas bayar melepas stok dan kuota voucher sebelum dihitung. */
    private function segarkanStok(Request $request): void
    {
        if ($produk = $request->user()->cartItems()->first()?->product) {
            PembatalanPesanan::akhiriYangLewat($produk->business_id);
        }
    }

    private function simpanKode(Request $request): void
    {
        $kode = $request->input('kode_promo');
        $request->session()->put(self::SESI_KODE, is_string($kode) ? Str::limit($kode, 50, '') : null);
    }
}
