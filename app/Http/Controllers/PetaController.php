<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PetaController extends Controller
{
    public function index(Request $request): View
    {
        return view('peta.index', [
            'klaster' => BusinessCategory::orderBy('nama_kategori')->get(),
            'provinsi' => Business::approved()->whereNotNull('provinsi')->distinct()->orderBy('provinsi')->pluck('provinsi'),
            'ikon' => $this->ikonKlaster(),
            'awal' => $request->only(['q', 'klaster', 'provinsi']),
        ]);
    }

    public function direktori(Request $request): View
    {
        $usaha = $this->kueri($request)->orderByDesc('is_featured')->latest()->paginate(12)->withQueryString();

        return view('peta.direktori', [
            'usaha' => $usaha,
            'klaster' => BusinessCategory::orderBy('nama_kategori')->get(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'between:1,500'],
            'q' => ['nullable', 'string', 'max:100'],
            'urut' => ['nullable', 'in:relevan,rating,jarak,terbaru'],
        ]);

        $query = $this->kueri($request);
        $punya = $request->filled('lat') && $request->filled('lng');
        $lat = (float) $request->query('lat');
        $lng = (float) $request->query('lng');
        $radius = (float) $request->query('radius', 25);

        if ($punya) {
            // Prafilter kotak (murah di SQL), jarak tepat dihitung di PHP (Haversine)
            $dLat = $radius / 111.0;
            $dLng = $radius / (111.0 * max(0.1, cos(deg2rad($lat))));
            $query->whereBetween('latitude', [$lat - $dLat, $lat + $dLat])
                ->whereBetween('longitude', [$lng - $dLng, $lng + $dLng]);
        }

        $koleksi = $query->limit(500)->get()->map(function (Business $b) use ($punya, $lat, $lng) {
            $b->jarak = $punya ? round(Business::haversine($lat, $lng, (float) $b->latitude, (float) $b->longitude), 1) : null;

            return $b;
        });

        if ($punya) {
            $koleksi = $koleksi->filter(fn ($b) => $b->jarak <= $radius);
        }

        $koleksi = match ($request->query('urut')) {
            'rating' => $koleksi->sortByDesc(fn ($b) => (float) $b->reviews_avg_rating),
            'jarak' => $punya ? $koleksi->sortBy('jarak') : $koleksi,
            'terbaru' => $koleksi->sortByDesc('id'),
            default => $koleksi->sortByDesc(fn ($b) => [(int) $b->is_featured, (float) $b->reviews_avg_rating]),
        };

        $data = $koleksi->values()->map(fn (Business $b) => [
            'id' => $b->id,
            'nama' => $b->nama_usaha,
            'klaster' => $b->category?->nama_kategori,
            'warna' => $b->category?->warna() ?? '#581C87',
            'ikon' => $b->category?->ikon() ?? 'store',
            'lat' => (float) $b->latitude,
            'lng' => (float) $b->longitude,
            'kota' => $b->kota_kabupaten,
            'alamat' => $b->alamat_lengkap,
            'rating' => $b->reviews_count ? round((float) $b->reviews_avg_rating, 1) : null,
            'ulasan' => (int) $b->reviews_count,
            'jarak' => $b->jarak,
            'jarak_kampus' => $b->jarakDariKampus(),
            'cover' => $b->coverUrl(),
            'logo' => $b->logoUrl(),
            'url' => $b->url(),
            'rute' => $b->getDirectionsLink(),
            'unggulan' => (bool) $b->is_featured,
            'buka' => $b->statusBuka(),
            'tags' => array_slice($b->tags ?? [], 0, 3),
        ]);

        return response()->json(['data' => $data, 'total' => $data->count()]);
    }

    /** @return array<string, string> nama ikon => markup SVG dari komponen x-icon */
    private function ikonKlaster(): array
    {
        return BusinessCategory::all()->push(new BusinessCategory)
            ->mapWithKeys(fn (BusinessCategory $k) => [$k->ikon() => $k->ikonSvg()])->all();
    }

    /** Kueri dasar + filter teks/klaster/provinsi/unggulan (dipakai peta dan direktori). */
    private function kueri(Request $request)
    {
        return Business::approved()
            ->with('category')
            ->withAvg('reviews', 'rating')->withCount('reviews')
            ->when($request->query('q'), function ($q, $kata) {
                $kata = str_replace(['%', '_'], ['\%', '\_'], trim($kata));
                $q->where(fn ($w) => $w
                    ->where('nama_usaha', 'like', "%{$kata}%")
                    ->orWhere('deskripsi', 'like', "%{$kata}%")
                    ->orWhere('kota_kabupaten', 'like', "%{$kata}%")
                    ->orWhere(DB::raw('CAST(tags AS CHAR)'), 'like', "%{$kata}%")
                    // whereHas memakai EXISTS, jadi usaha dengan beberapa produk cocok tetap muncul satu kali.
                    ->orWhereHas('products', fn ($p) => $p->aktif()->where('nama_produk', 'like', "%{$kata}%"))
                    ->orWhereHas('category', fn ($c) => $c->where('nama_kategori', 'like', "%{$kata}%")));
            })
            ->when($request->query('klaster'), fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->query('provinsi'), fn ($q, $p) => $q->where('provinsi', $p))
            ->when($request->boolean('unggulan'), fn ($q) => $q->where('is_featured', true));
    }
}
