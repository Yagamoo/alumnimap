<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Support\BerkasPrivat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VerifikasiUlangController extends Controller
{
    public function create(): View|RedirectResponse
    {
        $profil = auth()->user()->alumniProfile;
        if ($profil->status_verifikasi !== 'rejected') {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.verifikasi-ulang', compact('profil'));
    }

    public function store(Request $request): RedirectResponse
    {
        $profil = $request->user()->alumniProfile;
        abort_unless($profil->status_verifikasi === 'rejected', 403);

        $request->validate(
            ['file_ijazah' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048']],
            ['file_ijazah.required' => 'Berkas ijazah wajib diunggah.', 'file_ijazah.mimes' => 'Format berkas harus PDF, JPG, atau PNG.', 'file_ijazah.max' => 'Ukuran berkas maksimal 2 MB.']
        );

        $path = BerkasPrivat::simpan($request->file('file_ijazah'), 'ijazah');

        DB::transaction(function () use ($profil, $path, $request) {
            $lama = $profil->file_ijazah;
            $profil->update(['file_ijazah' => $path, 'status_verifikasi' => 'pending', 'alasan_penolakan' => null, 'verified_at' => null]);
            $request->user()->update(['status_verifikasi' => 'pending']);
            if ($lama && $lama !== $path) {
                Storage::disk('local')->delete($lama);
            }
        });

        return redirect()->route('portal.dashboard')->with('success', 'Ijazah baru terkirim. Tim DAK akan memeriksanya kembali.');
    }
}
