<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\BusinessAnalytic;
use App\Models\Review;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $profil = auth()->user()->alumniProfile;
        $ids = $profil->businesses()->pluck('id');

        $interaksi = BusinessAnalytic::whereIn('business_id', $ids)
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())->get(['jenis_interaksi', 'created_at']);

        $bulan = collect(range(6, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $grafik = $bulan->map(fn ($b) => [
            'label' => $b->translatedFormat('M'),
            'nilai' => $interaksi->where('jenis_interaksi', 'view_profile')
                ->filter(fn ($r) => $r->created_at->isSameMonth($b))->count(),
        ]);

        $ulasan = Review::whereIn('business_id', $ids);

        return view('portal.dashboard', [
            'profil' => $profil,
            'stat' => [
                'usaha' => $profil->businesses()->count(),
                'aktif' => $profil->businesses()->where('status_verifikasi', 'approved')->count(),
                'dilihat' => $interaksi->where('jenis_interaksi', 'view_profile')->count(),
                'rute' => $interaksi->where('jenis_interaksi', 'click_route')->count(),
                'kontak' => $interaksi->where('jenis_interaksi', 'click_contact')->count(),
                'rating' => round((float) (clone $ulasan)->avg('rating'), 1),
                'ulasan' => (clone $ulasan)->count(),
            ],
            'grafik' => $grafik,
            'usaha' => $profil->businesses()->with('category')->latest()->limit(3)->get(),
            'ulasanTerbaru' => Review::with(['user', 'business'])->whereIn('business_id', $ids)->latest()->limit(3)->get(),
        ]);
    }
}
