<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\PembatalanPesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pesanan dari sisi pembeli. */
class PesananController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $this->izinkan($request, $order);
        $this->akhiriJikaLewat($order);

        return view('pesanan.show', ['pesanan' => $order->load(['items', 'business', 'promoVoucher'])]);
    }

    public function batalkan(Request $request, Order $order): RedirectResponse
    {
        $this->izinkan($request, $order);
        $this->akhiriJikaLewat($order);

        return PembatalanPesanan::batalkan($order, 'cancel')
            ? back()->with('success', "Pesanan {$order->order_number} dibatalkan.")
            : back()->with('error', 'Pesanan ini sudah tidak bisa dibatalkan.');
    }

    private function izinkan(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 403, 'Anda tidak memiliki akses ke pesanan ini.');
    }

    /** Scheduler mungkin belum sempat berjalan, jadi batas bayar juga diperiksa di sini. */
    private function akhiriJikaLewat(Order $order): void
    {
        if ($order->sudahLewatBatas()) {
            PembatalanPesanan::batalkan($order, 'expire');
        }
    }
}
