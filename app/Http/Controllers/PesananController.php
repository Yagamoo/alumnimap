<?php

namespace App\Http\Controllers;

use App\Exceptions\MidtransGagal;
use App\Exceptions\PembayaranDitolak;
use App\Models\Order;
use App\Support\PembatalanPesanan;
use App\Support\Pembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/** Pesanan dari sisi pembeli. */
class PesananController extends Controller
{
    public function index(Request $request): View
    {
        PembatalanPesanan::akhiriYangLewat(userId: $request->user()->id);

        return view('pesanan.index', [
            'pesanan' => $request->user()->orders()->with(['business', 'items', 'masalahTerbuka'])->latest('id')->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->izinkan($request, $order);
        $this->akhiriJikaLewat($order);

        return view('pesanan.show', ['pesanan' => $order->load(['items.product.business.alumniProfile.user', 'business', 'promoVoucher', 'payment', 'masalah' => fn ($q) => $q->orderBy('id')])]);
    }

    /** Siapkan token, lalu halaman detail membuka jendela Snap. */
    public function bayar(Request $request, Order $order): RedirectResponse
    {
        $this->izinkan($request, $order);

        try {
            Pembayaran::token($order);
        } catch (PembayaranDitolak $e) {
            return $this->keDetail($order)->with('error', $e->getMessage());
        } catch (MidtransGagal $e) {
            Log::warning("Token {$order->order_number} gagal dibuat: {$e->getMessage()}");

            return $this->keDetail($order)->with('error', 'Layanan pembayaran sedang tidak bisa dihubungi. Pesanan Anda aman, silakan coba lagi beberapa saat lagi.');
        }

        return $this->keDetail($order)->with('buka_snap', true);
    }

    public function cekStatus(Request $request, Order $order): RedirectResponse
    {
        $this->izinkan($request, $order);
        if (! Pembayaran::segarkan($order)) {
            return $this->keDetail($order)->with('error', 'Status belum bisa dicek karena layanan pembayaran tidak bisa dihubungi. Silakan coba lagi.');
        }

        [$jenis, $pesan] = match (true) {
            $order->status_pembayaran === 'settlement' => ['success', 'Pembayaran sudah diterima.'],
            $order->status_pembayaran !== 'pending' => ['info', 'Pesanan ini sudah berakhir.'],
            $order->payment()->value('transaction_status') === 'deny' => ['info', 'Pembayaran terakhir ditolak. Anda bisa mencoba lagi.'],
            default => ['info', 'Pembayaran belum diterima.'],
        };

        return $this->keDetail($order)->with($jenis, $pesan);
    }

    public function batalkan(Request $request, Order $order): RedirectResponse
    {
        $this->izinkan($request, $order);
        $this->akhiriJikaLewat($order);
        if ($order->status_pembayaran !== 'pending') {
            return $this->keDetail($order)->with('error', 'Pesanan ini sudah tidak bisa dibatalkan.');
        }

        if ($order->masalahTerbuka()->exists()) {
            return $this->keDetail($order)->with('error', 'Pembayaran pesanan ini sedang ditinjau admin, jadi belum bisa dibatalkan.');
        }

        [$jenis, $pesan] = match (Pembayaran::batalkan($order)) {
            'batal' => ['success', "Pesanan {$order->order_number} dibatalkan."],
            'lunas' => ['error', 'Pembayaran pesanan ini ternyata sudah diterima, jadi pesanan tidak dibatalkan.'],
            'tertahan' => ['error', 'Pesanan belum dibatalkan karena pembayarannya sedang diperiksa. Silakan coba lagi beberapa saat lagi.'],
            'gagal' => ['error', 'Pesanan belum dibatalkan karena layanan pembayaran tidak bisa dihubungi. Silakan coba lagi.'],
        };

        return $this->keDetail($order)->with($jenis, $pesan);
    }

    private function keDetail(Order $order): RedirectResponse
    {
        return redirect()->route('pesanan.show', $order);
    }

    private function izinkan(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 403, 'Anda tidak memiliki akses ke pesanan ini.');
    }

    /** Scheduler mungkin belum sempat berjalan, jadi batas bayar juga diperiksa di sini. */
    private function akhiriJikaLewat(Order $order): void
    {
        if ($order->sudahLewatBatas()) {
            Pembayaran::segarkan($order);
        }
    }
}
