<?php

namespace App\Http\Controllers;

use App\Exceptions\MidtransGagal;
use App\Support\Midtrans;
use App\Support\Pembayaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransController extends Controller
{
    /** Webhook publik tanpa CSRF. Midtrans mengirim ulang jika balasannya bukan 2xx. */
    public function __invoke(Request $request): JsonResponse
    {
        $isi = $request->all();
        if (! Midtrans::sah($isi)) {
            return response()->json(['pesan' => 'Signature tidak sah.'], 403);
        }

        try {
            Pembayaran::terimaNotifikasi($isi);
        } catch (MidtransGagal $e) {
            Log::warning("Notifikasi {$isi['order_id']} belum bisa diproses: {$e->getMessage()}");

            return response()->json(['pesan' => 'Coba kirim lagi nanti.'], 500);
        }

        return response()->json(['pesan' => 'Diterima.']);
    }
}
