<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Support\Statistik;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        $kategori = BusinessCategory::query()
            ->withCount(['businesses as usaha_count' => fn ($q) => $q->approved()])
            ->orderBy('id')
            ->get();

        // Featured dulu, lalu rating tertinggi. Carousel menampilkan maksimal 8.
        $unggulan = Business::approved()
            ->with(['category', 'alumniProfile'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->orderByDesc('is_featured')
            ->orderByDesc('reviews_avg_rating')
            ->take(8)
            ->get();

        $provinsi = Business::approved()
            ->whereNotNull('provinsi')
            ->distinct()
            ->orderBy('provinsi')
            ->pluck('provinsi');

        return view('landing', [
            'stat' => Statistik::ringkas(),
            'kategori' => $kategori,
            'unggulan' => $unggulan,
            'provinsi' => $provinsi,
            'tagUsaha' => $unggulan->flatMap(fn ($b) => collect($b->tags)->take(1)->map(fn ($t) => [$t, $b->category->warna()]))->unique(0)->take(4),
            'pin' => $this->pinPeta($unggulan),
        ]);
    }

    /**
     * Posisi pin (persen) di preview peta, diproyeksikan dari lat/lng relatif ke kampus.
     * Hanya visual: usaha yang terlalu jauh, atau yang pinnya akan menumpuk label kampus,
     * kartu di bawah, atau pin lain, tidak ditampilkan.
     */
    private function pinPeta($usaha): array
    {
        $kampus = config('amikom.kampus');
        $skala = 900; // 0,01 derajat ≈ 9% lebar kartu

        return $usaha
            ->filter(fn ($b) => abs($b->latitude - $kampus['lat']) < 0.05 && abs($b->longitude - $kampus['lng']) < 0.05)
            ->map(fn ($b) => [
                'usaha' => $b,
                'x' => max(12, min(88, 50 + ((float) $b->longitude - $kampus['lng']) * $skala)),
                'y' => 45 - ((float) $b->latitude - $kampus['lat']) * $skala,
            ])
            ->filter(fn ($p) => $p['y'] >= 24 && $p['y'] <= 62)
            ->reduce(function ($pin, $p) {
                // Lebar label sekitar 20% kartu, dan label kampus sedikit lebih sempit.
                $kosong = collect([...$pin, ['x' => 50, 'y' => 48, 'jarak' => 18]])->every(fn ($q) => abs($q['x'] - $p['x']) >= ($q['jarak'] ?? 21) || abs($q['y'] - $p['y']) >= 20);

                return $kosong && $pin->count() < 4 ? $pin->push($p) : $pin;
            }, collect())
            ->all();
    }
}
