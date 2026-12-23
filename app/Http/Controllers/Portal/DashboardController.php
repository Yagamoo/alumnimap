<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\StatistikUsaha;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $profil = auth()->user()->alumniProfile;
        $ids = $profil->businesses()->pluck('id');

        $periode = StatistikUsaha::periode('6-bulan');
        $interaksi = StatistikUsaha::interaksi($ids->all(), $periode);

        $ulasan = Review::whereIn('business_id', $ids);

        return view('portal.dashboard', [
            'profil' => $profil,
            'stat' => [
                'usaha' => $profil->businesses()->count(),
                'aktif' => $profil->businesses()->where('status_verifikasi', 'approved')->count(),
                'dilihat' => $interaksi['view_profile']['total'],
                'rute' => $interaksi['click_route']['total'],
                'kontak' => $interaksi['click_contact']['total'],
                'rating' => round((float) (clone $ulasan)->avg('rating'), 1),
                'ulasan' => (clone $ulasan)->count(),
            ],
            'grafik' => $interaksi['view_profile'],
            'periode' => $periode,
            'usaha' => $profil->businesses()->with('category')->latest()->limit(3)->get(),
            'ulasanTerbaru' => Review::with(['user', 'business'])->whereIn('business_id', $ids)->latest()->limit(3)->get(),
        ]);
    }
}
