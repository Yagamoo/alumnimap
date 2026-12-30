<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UsahaRequest;
use App\Models\Business;
use App\Support\BerkasPrivat;
use App\Support\DampakPesanan;
use App\Support\FormUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UsahaController extends Controller
{
    private const TAB = ['semua', 'approved', 'pending', 'draft', 'rejected', 'suspended'];

    public function index(Request $request): View
    {
        $profil = $request->user()->alumniProfile;
        $tab = in_array($request->query('tab'), self::TAB) ? $request->query('tab') : 'semua';

        $hitung = $profil->businesses()->selectRaw('status_verifikasi, count(*) as n')->groupBy('status_verifikasi')->pluck('n', 'status_verifikasi')->all();
        $hitung['semua'] = array_sum($hitung);

        $usaha = $profil->businesses()->with('category')
            ->when($tab !== 'semua', fn ($q) => $q->where('status_verifikasi', $tab))
            ->when($request->query('q'), fn ($q, $k) => $q->where('nama_usaha', 'like', "%{$k}%"))
            ->latest()->get();

        return view('portal.usaha.index', compact('usaha', 'tab', 'hitung'));
    }

    public function create(): View|RedirectResponse
    {
        if (! Gate::allows('create', Business::class)) {
            return redirect()->route('portal.dashboard')->with('error', 'Pendaftaran usaha dibuka setelah verifikasi alumni disetujui admin DAK.');
        }

        return view('portal.usaha.form', FormUsaha::data(new Business(['radius_layanan_km' => 25])));
    }

    public function store(UsahaRequest $request): RedirectResponse
    {
        Gate::authorize('create', Business::class);

        $usaha = new Business(['alumni_id' => $request->user()->alumniProfile->id]);
        $usaha->status_verifikasi = $request->ajukan() ? 'pending' : 'draft';
        FormUsaha::isi($usaha, $request);
        $usaha->save();

        return redirect()->route('portal.usaha.index')->with('success', $request->ajukan()
            ? "Usaha {$usaha->nama_usaha} dikirim untuk diverifikasi admin DAK."
            : "Draft usaha {$usaha->nama_usaha} tersimpan.");
    }

    public function edit(Business $business): View
    {
        Gate::authorize('update', $business);

        return view('portal.usaha.form', FormUsaha::data($business));
    }

    public function update(UsahaRequest $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $awal = $business->status_verifikasi;
        $berubahKritis = $this->perubahanKritis($business, $request);

        FormUsaha::isi($business, $request);

        $pesan = "Perubahan {$business->nama_usaha} tersimpan.";
        if ($awal === 'approved') {
            if ($berubahKritis) {
                // Nama, koordinat, atau NIB berubah: wajib diverifikasi ulang.
                $business->status_verifikasi = 'pending';
                $business->verified_at = null;
                $pesan = 'Perubahan nama, lokasi, atau NIB memerlukan verifikasi ulang. Usaha disembunyikan dari peta sampai disetujui kembali.';
            }
        } elseif ($request->ajukan()) {
            $business->status_verifikasi = 'pending';
            $business->alasan_penolakan = null;
            $pesan = "Usaha {$business->nama_usaha} dikirim untuk diverifikasi admin DAK.";
        } elseif ($awal === 'pending') {
            $business->status_verifikasi = 'draft';
            $pesan = 'Pengajuan ditarik dan disimpan sebagai draft.';
        }

        $business->save();

        return redirect()->route('portal.usaha.index')->with('success', $pesan);
    }

    /** Ajukan draft / usaha ditolak dari daftar, tanpa membuka form. */
    public function ajukan(Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);
        abort_unless(in_array($business->status_verifikasi, ['draft', 'rejected']), 403);

        if ($kurang = $business->kurangUntukDiajukan()) {
            return redirect()->route('portal.usaha.edit', $business)
                ->with('error', 'Lengkapi dulu: '.implode(', ', $kurang).'.');
        }

        $business->update(['status_verifikasi' => 'pending', 'alasan_penolakan' => null]);

        return back()->with('success', "Usaha {$business->nama_usaha} dikirim untuk diverifikasi.");
    }

    public function destroy(Business $business): RedirectResponse
    {
        Gate::authorize('delete', $business);
        $penghalang = DB::transaction(function () use ($business) {
            Business::whereKey($business->id)->lockForUpdate()->first();
            if (! $penghalang = DampakPesanan::penghalangHapus($business, "Usaha {$business->nama_usaha}")) {
                $business->delete(); // soft delete
            }

            return $penghalang;
        });
        if ($penghalang) {
            return back()->with('error', $penghalang);
        }

        return redirect()->route('portal.usaha.index')->with('success', "Usaha {$business->nama_usaha} dihapus.");
    }

    public function nib(Business $business)
    {
        Gate::authorize('update', $business);
        abort_unless($business->file_nib && Storage::disk('local')->exists($business->file_nib), 404);

        return BerkasPrivat::tampilkan($business->file_nib);
    }

    // ----------------------------------------------------------------

    private function perubahanKritis(Business $b, UsahaRequest $r): bool
    {
        return $b->nama_usaha !== $r->input('nama_usaha')
            || ($r->filled('latitude') && round((float) $b->latitude, 5) !== round((float) $r->input('latitude'), 5))
            || ($r->filled('longitude') && round((float) $b->longitude, 5) !== round((float) $r->input('longitude'), 5))
            || ($b->nomor_nib ?: null) !== $r->input('nomor_nib')
            || $r->hasFile('file_nib');
    }
}
