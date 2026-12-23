<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessAnalytic;
use App\Models\BusinessReport;
use App\Models\Review;
use App\Rules\TanpaKataTerlarang;
use App\Support\PembatalanPesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UsahaPublikController extends Controller
{
    public function show(Request $request, Business $business, ?string $slug = null): View|RedirectResponse
    {
        $user = $request->user();
        $pemilik = $this->pemilik($business, $user);

        // Usaha yang belum disetujui hanya terlihat oleh pemilik dan admin (pratinjau).
        abort_unless($business->status_verifikasi === 'approved' || $pemilik || $user?->isAdmin(), 404);

        if (($slug ?? '') !== Str::slug($business->nama_usaha)) {
            return redirect()->to($business->url(), 301);
        }

        $this->catat($request, $business, 'view_profile', "dilihat.{$business->id}");

        PembatalanPesanan::akhiriYangLewat($business->id); // stok yang tampil sudah termasuk pesanan kedaluwarsa
        $business->load(['category', 'alumniProfile']);

        $distribusi = Review::where('business_id', $business->id)->selectRaw('rating, count(*) as n')->groupBy('rating')->pluck('n', 'rating');
        $jumlah = $distribusi->sum();
        $rata = $jumlah ? round($distribusi->map(fn ($n, $r) => $n * $r)->sum() / $jumlah, 1) : null;

        return view('usaha.show', [
            'usaha' => $business,
            'produk' => $business->products()->aktif()->with('fotoProducts')->latest('id')->get(),
            'ulasan' => Review::where('business_id', $business->id)->latest()->paginate(5, ['*'], 'ulasan')->withQueryString(),
            'distribusi' => $distribusi,
            'jumlah' => $jumlah,
            'rata' => $rata,
            'ulasanSaya' => $user ? Review::where('business_id', $business->id)->where('user_id', $user->id)->first() : null,
            'laporanAktif' => $user ? BusinessReport::where('business_id', $business->id)->where('user_id', $user->id)->whereIn('status_laporan', ['pending', 'investigasi'])->exists() : false,
            'pemilik' => $pemilik,
            'bolehBeli' => $business->status_verifikasi === 'approved' && ! $pemilik && (! $user || $user->bisaBelanja()),
            'serupa' => Business::approved()->with('category')->where('category_id', $business->category_id)->whereKeyNot($business->id)->limit(3)->get(),
        ]);
    }

    public function ulasan(Request $request, Business $business): RedirectResponse
    {
        abort_unless($business->status_verifikasi === 'approved', 404);
        $user = $request->user();

        if ($this->pemilik($business, $user)) {
            return back()->with('error', 'Anda tidak dapat mengulas usaha milik sendiri.');
        }

        // Honeypot: bot mengisi kolom tersembunyi; berpura-pura sukses.
        if ($request->filled('website')) {
            return back()->with('success', 'Ulasan Anda tersimpan.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'min:10', 'max:500', 'not_regex:/(https?:\/\/|www\.|\.com|\.id\b)/i', new TanpaKataTerlarang],
        ], [
            'rating.required' => 'Pilih rating 1 sampai 5 bintang.',
            'rating.between' => 'Rating harus 1 sampai 5.',
            'komentar.min' => 'Komentar minimal 10 karakter.',
            'komentar.max' => 'Komentar maksimal 500 karakter.',
            'komentar.not_regex' => 'Komentar tidak boleh memuat tautan.',
        ]);

        Review::updateOrCreate(
            ['business_id' => $business->id, 'user_id' => $user->id],
            ['nama_pengulas' => Str::limit($user->display_name, 100, ''), 'rating' => $data['rating'], 'komentar' => $data['komentar'] ?? null],
        );

        return redirect()->to($business->url().'#ulasan')->with('success', 'Terima kasih, ulasan Anda tersimpan.');
    }

    public function laporan(Request $request, Business $business): RedirectResponse
    {
        abort_unless($business->status_verifikasi === 'approved', 404);
        $user = $request->user();

        if ($this->pemilik($business, $user)) {
            return back()->with('error', 'Anda tidak dapat melaporkan usaha milik sendiri.');
        }

        $data = $request->validate([
            'alasan_laporan' => ['required', 'in:'.implode(',', array_keys(config('amikom.alasan_laporan')))],
            'deskripsi_laporan' => ['required_if:alasan_laporan,lainnya', 'nullable', 'string', 'min:10', 'max:1000'],
        ], [
            'alasan_laporan.required' => 'Pilih alasan laporan.',
            'deskripsi_laporan.required_if' => 'Jelaskan alasan laporan Anda.',
            'deskripsi_laporan.min' => 'Penjelasan minimal 10 karakter.',
        ]);

        $aktif = BusinessReport::where('business_id', $business->id)->where('user_id', $user->id)
            ->whereIn('status_laporan', ['pending', 'investigasi'])->exists();
        if ($aktif) {
            return back()->with('info', 'Laporan Anda sebelumnya masih diproses admin.');
        }

        BusinessReport::create([
            'business_id' => $business->id, 'user_id' => $user->id,
            'alasan_laporan' => $data['alasan_laporan'], 'deskripsi_laporan' => $data['deskripsi_laporan'] ?? null,
            'status_laporan' => 'pending',
        ]);

        return back()->with('success', 'Laporan terkirim. Tim DAK akan meninjaunya.');
    }

    /** Catat klik rute/kontak. Rutenya memakai block() supaya dua klik bersamaan dalam satu sesi tetap dihitung sekali. */
    public function interaksi(Request $request, Business $business): Response
    {
        $data = $request->validate(['jenis' => ['required', 'in:click_route,click_contact']]);
        $this->catat($request, $business, $data['jenis'], "klik.{$data['jenis']}.{$business->id}");

        return response()->noContent();
    }

    /** Sekali per sesi per usaha per jenis. Hanya usaha aktif, bukan dari pemilik atau admin. */
    private function catat(Request $request, Business $business, string $jenis, string $kunci): void
    {
        $user = $request->user();
        if ($business->status_verifikasi !== 'approved' || $this->pemilik($business, $user) || $user?->isAdmin() || $request->session()->has($kunci)) {
            return;
        }
        BusinessAnalytic::create(['business_id' => $business->id, 'jenis_interaksi' => $jenis]);
        $request->session()->put($kunci, true);
    }

    private function pemilik(Business $b, $user): bool
    {
        return $user && $user->alumniProfile && $b->alumni_id === $user->alumniProfile->id;
    }
}
