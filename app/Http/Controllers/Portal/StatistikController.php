<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Support\StatistikUsaha;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatistikController extends Controller
{
    public function __invoke(Request $request): View
    {
        $daftar = $request->user()->alumniProfile->businesses()->orderBy('nama_usaha')->get(['id', 'nama_usaha', 'status_verifikasi'])->keyBy('id');

        // Tanpa pilihan berarti semua usaha. Id yang bukan miliknya, sudah dihapus, atau tidak ada sama-sama ditolak.
        $pilih = $request->query('usaha');
        if ($pilih !== null && $pilih !== '') {
            abort_unless(is_string($pilih) && ctype_digit($pilih) && $daftar->has((int) $pilih), 403, 'Usaha ini bukan milik Anda.');
        }
        $usaha = $pilih ? $daftar[(int) $pilih] : null;

        $rentang = $request->query('rentang');
        $rentang = is_string($rentang) && isset(StatistikUsaha::RENTANG[$rentang]) ? $rentang : StatistikUsaha::BAWAAN;
        $periode = StatistikUsaha::periode($rentang);
        $ids = $usaha ? [$usaha->id] : $daftar->keys()->all();

        return view('portal.statistik', [
            'daftar' => $daftar, 'usaha' => $usaha, 'rentang' => $rentang, 'periode' => $periode,
            'interaksi' => StatistikUsaha::interaksi($ids, $periode),
            'penjualan' => StatistikUsaha::penjualan($ids, $periode),
            'terlaris' => StatistikUsaha::terlaris($ids, $periode),
            'ulasan' => StatistikUsaha::ulasan($ids),
        ]);
    }
}
