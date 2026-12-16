<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UsahaRequest;
use App\Models\Business;
use App\Models\BusinessCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('portal.usaha.form', $this->dataForm(new Business(['radius_layanan_km' => 25])));
    }

    public function store(UsahaRequest $request): RedirectResponse
    {
        Gate::authorize('create', Business::class);

        $usaha = new Business(['alumni_id' => $request->user()->alumniProfile->id]);
        $usaha->status_verifikasi = $request->ajukan() ? 'pending' : 'draft';
        $this->isi($usaha, $request);
        $usaha->save();

        return redirect()->route('portal.usaha.index')->with('success', $request->ajukan()
            ? "Usaha {$usaha->nama_usaha} dikirim untuk diverifikasi admin DAK."
            : "Draft usaha {$usaha->nama_usaha} tersimpan.");
    }

    public function edit(Business $business): View
    {
        Gate::authorize('update', $business);

        return view('portal.usaha.form', $this->dataForm($business));
    }

    public function update(UsahaRequest $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $awal = $business->status_verifikasi;
        $berubahKritis = $this->perubahanKritis($business, $request);

        $this->isi($business, $request);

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

        $kurang = collect([
            'category_id' => 'klaster industri', 'deskripsi' => 'deskripsi', 'alamat_lengkap' => 'alamat lengkap',
            'latitude' => 'titik peta', 'kontak_bisnis' => 'nomor WhatsApp', 'nomor_nib' => 'nomor NIB', 'file_nib' => 'berkas NIB',
        ])->filter(fn ($label, $kolom) => blank($business->{$kolom}))->values();

        if ($kurang->isNotEmpty()) {
            return redirect()->route('portal.usaha.edit', $business)
                ->with('error', 'Lengkapi dulu: '.$kurang->implode(', ').'.');
        }

        $business->update(['status_verifikasi' => 'pending', 'alasan_penolakan' => null]);

        return back()->with('success', "Usaha {$business->nama_usaha} dikirim untuk diverifikasi.");
    }

    public function destroy(Business $business): RedirectResponse
    {
        Gate::authorize('delete', $business);
        $business->delete(); // soft delete

        return redirect()->route('portal.usaha.index')->with('success', "Usaha {$business->nama_usaha} dihapus.");
    }

    public function nib(Business $business)
    {
        Gate::authorize('update', $business);
        abort_unless($business->file_nib && Storage::disk('local')->exists($business->file_nib), 404);

        return Storage::disk('local')->response($business->file_nib);
    }

    // ----------------------------------------------------------------

    private function dataForm(Business $b): array
    {
        return [
            'usaha' => $b,
            'klaster' => BusinessCategory::orderBy('nama_kategori')->get(),
            'galeriLama' => collect($b->galeri ?? [])->map(fn ($p) => ['path' => $p, 'url' => Business::urlFile($p)])->filter(fn ($g) => $g['url'])->values(),
        ];
    }

    private function perubahanKritis(Business $b, UsahaRequest $r): bool
    {
        return $b->nama_usaha !== $r->input('nama_usaha')
            || ($r->filled('latitude') && round((float) $b->latitude, 5) !== round((float) $r->input('latitude'), 5))
            || ($r->filled('longitude') && round((float) $b->longitude, 5) !== round((float) $r->input('longitude'), 5))
            || ($r->filled('nomor_nib') && $b->nomor_nib !== $r->input('nomor_nib'))
            || $r->hasFile('file_nib');
    }

    /** Isi atribut dari request dan simpan berkas. Status diatur pemanggil. */
    private function isi(Business $b, UsahaRequest $r): void
    {
        $b->fill($r->safe()->only([
            'nama_usaha', 'bentuk_usaha', 'category_id', 'tahun_berdiri', 'jumlah_karyawan', 'slogan', 'deskripsi',
            'provinsi', 'kota_kabupaten', 'kecamatan', 'kode_pos', 'alamat_lengkap', 'latitude', 'longitude',
            'radius_layanan_km', 'kontak_bisnis', 'email_bisnis', 'link_website_sosmed', 'nomor_nib',
        ]));
        $b->tags = $r->input('tags') ?: null;
        $b->instagram = $r->filled('instagram') ? ltrim($r->input('instagram'), '@') : null;
        $b->jadwal_operasional = $r->input('jadwal');
        $b->jam_operasional = Business::ringkasJadwal($r->input('jadwal'));

        foreach (['logo' => 'logo_bisnis', 'foto_sampul' => 'foto_sampul'] as $input => $kolom) {
            if ($r->hasFile($input)) {
                $this->hapusPublik($b->{$kolom});
                $b->{$kolom} = $r->file($input)->store("usaha/{$input}", 'public');
            }
        }

        if ($r->hasFile('file_nib')) {
            if ($b->file_nib) {
                Storage::disk('local')->delete($b->file_nib);
            }
            $b->file_nib = $r->file('file_nib')->store('nib', 'local');
        }

        $galeri = collect($b->galeri ?? []);
        foreach ((array) $r->input('hapus_galeri') as $p) {
            if ($galeri->contains($p)) { // hanya path milik usaha ini
                $this->hapusPublik($p);
                $galeri = $galeri->reject(fn ($x) => $x === $p);
            }
        }
        foreach ((array) $r->file('galeri') as $f) {
            if ($galeri->count() < 4) {
                $galeri->push($f->store('usaha/galeri', 'public'));
            }
        }
        $b->galeri = $galeri->values()->all() ?: null;
    }

    private function hapusPublik(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
