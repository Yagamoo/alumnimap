<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Support\Statistik;

class LandingController extends Controller
{
    public function index()
    {
        $klaster = BusinessCategory::query()
            ->withCount(['businesses as usaha_count' => fn ($q) => $q->approved()])
            ->orderBy('id')
            ->get();

        $dasar = Business::approved()
            ->with(['category', 'alumniProfile'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        // Usaha unggulan: yang is_featured dulu, kalau kurang dari 4 diisi usaha ber-rating tertinggi.
        $unggulan = (clone $dasar)->where('is_featured', true)
            ->orderByDesc('reviews_avg_rating')->limit(4)->get();

        if ($unggulan->count() < 4) {
            $tambahan = (clone $dasar)->whereNotIn('id', $unggulan->pluck('id'))
                ->orderByDesc('reviews_avg_rating')->limit(4 - $unggulan->count())->get();
            $unggulan = $unggulan->concat($tambahan)->values();
        }

        $provinsi = Business::approved()->whereNotNull('provinsi')
            ->distinct()->orderBy('provinsi')->pluck('provinsi');

        return view('landing', [
            'stat' => Statistik::ambil(),
            'klaster' => $klaster,
            'unggulan' => $unggulan,
            'provinsi' => $provinsi,
            'testimoni' => config('amikom.testimoni'),
        ]);
    }
}
