<?php

namespace App\Support;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Usaha yang sedang dibuka di halaman Produk dan Voucher portal alumni. */
class PilihUsaha
{
    /** @return array{daftar: Collection<int, Business>, usaha: ?Business, terkunci: ?string} */
    public static function dari(Request $request): array
    {
        $daftar = $request->user()->alumniProfile->businesses()->orderBy('nama_usaha')->get()
            ->sortBy(fn (Business $b) => $b->status_verifikasi !== 'approved')->values();

        $usaha = $request->filled('usaha')
            ? ($daftar->firstWhere('id', (int) $request->query('usaha')) ?? abort(404))
            : $daftar->first();

        return ['daftar' => $daftar, 'usaha' => $usaha, 'terkunci' => $usaha?->alasanKatalogTerkunci()];
    }
}
