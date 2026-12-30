<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Support\BerkasPrivat;
use App\Support\Whatsapp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VerifikasiUsahaController extends Controller
{
    private const TAB = ['menunggu' => 'pending', 'terverifikasi' => 'approved', 'ditolak' => 'rejected'];

    private const BUKAN_PENDING = 'Hanya usaha yang menunggu verifikasi yang dapat disetujui atau ditolak.';

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TAB) || $request->query('tab') === 'semua' ? $request->query('tab') : 'menunggu';

        $daftar = Business::with(['category', 'alumniProfile'])
            ->when(isset(self::TAB[$tab]), fn ($q) => $q->where('status_verifikasi', self::TAB[$tab]))
            ->when(! isset(self::TAB[$tab]), fn ($q) => $q->whereIn('status_verifikasi', ['pending', 'approved', 'rejected']))
            ->when($request->query('q'), fn ($q, $k) => $q->where('nama_usaha', 'like', "%{$k}%"))
            ->when($request->query('klaster'), fn ($q, $v) => $q->where('category_id', $v))
            ->orderByRaw("status_verifikasi = 'pending' desc")
            ->latest()->paginate(8)->withQueryString();

        $terpilih = $request->query('pilih') ? Business::with(['category', 'alumniProfile.user'])->find($request->query('pilih')) : null;
        $terpilih ??= $daftar->first()?->load(['category', 'alumniProfile.user']);

        $hitung = ['menunggu' => 0, 'terverifikasi' => 0, 'ditolak' => 0];
        foreach (Business::select('status_verifikasi', DB::raw('count(*) as n'))->groupBy('status_verifikasi')->pluck('n', 'status_verifikasi') as $st => $n) {
            if ($k = array_search($st, self::TAB, true)) {
                $hitung[$k] = $n;
            }
        }
        $hitung['semua'] = array_sum($hitung);

        return view('admin.usaha.index', [
            'tab' => $tab, 'daftar' => $daftar, 'terpilih' => $terpilih, 'hitung' => $hitung,
            'klasterList' => BusinessCategory::orderBy('nama_kategori')->get(),
        ]);
    }

    public function nib(Business $business)
    {
        abort_unless($business->file_nib && Storage::disk('local')->exists($business->file_nib), 404, 'Berkas NIB tidak ditemukan.');

        return BerkasPrivat::tampilkan($business->file_nib);
    }

    public function setujui(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate(['catatan_internal' => ['nullable', 'string', 'max:1000']]);
        if ($business->status_verifikasi !== 'pending') {
            return back()->with('error', self::BUKAN_PENDING);
        }
        if ($business->pemilikTidakAktif()) {
            return back()->with('error', 'Usaha tidak dapat disetujui karena akun pemiliknya disuspend atau sudah dihapus.');
        }
        $this->setujuiSatu($business, $data['catatan_internal'] ?? null);

        return back()->with('success', "Usaha {$business->nama_usaha} disetujui dan tampil di peta.");
    }

    public function tolak(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
            'catatan_internal' => ['nullable', 'string', 'max:1000'],
        ], ['alasan_penolakan.required' => 'Alasan penolakan wajib diisi.', 'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.']);

        if ($business->status_verifikasi !== 'pending') {
            return back()->with('error', self::BUKAN_PENDING);
        }
        $this->tolakSatu($business, $data['alasan_penolakan'], $data['catatan_internal'] ?? null);

        return back()->with('success', "Usaha {$business->nama_usaha} ditolak.");
    }

    public function massal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'aksi' => ['required', 'in:setujui,tolak'],
            'alasan_penolakan' => ['required_if:aksi,tolak', 'nullable', 'string', 'min:5', 'max:500'],
        ], ['ids.required' => 'Pilih minimal satu usaha.', 'alasan_penolakan.required_if' => 'Alasan penolakan wajib diisi.']);

        $setujui = $data['aksi'] === 'setujui';
        [$dilewati, $usaha] = Business::with('alumniProfile.user')
            ->whereIn('id', $data['ids'])->where('status_verifikasi', 'pending')->get()
            ->partition(fn (Business $b) => $setujui && $b->pemilikTidakAktif());

        foreach ($usaha as $b) {
            $setujui ? $this->setujuiSatu($b) : $this->tolakSatu($b, $data['alasan_penolakan']);
        }

        $pesan = $usaha->count().' usaha '.($setujui ? 'disetujui' : 'ditolak').'.';
        if ($dilewati->isNotEmpty()) {
            $pesan .= " {$dilewati->count()} usaha dilewati karena akun pemiliknya disuspend atau sudah dihapus.";
        }

        return back()->with($usaha->isEmpty() && $dilewati->isNotEmpty() ? 'error' : 'success', $pesan);
    }

    private function setujuiSatu(Business $b, ?string $catatan = null): void
    {
        $b->update([
            'status_verifikasi' => 'approved', 'alasan_penolakan' => null,
            'verified_at' => now(), 'verified_by' => auth()->id(),
            'catatan_internal' => $catatan ?? $b->catatan_internal,
        ]);
        AuditLog::catat('usaha.setujui', $b, "Menyetujui usaha {$b->nama_usaha}");
        $this->kabari($b, fn ($nama, $wa) => Whatsapp::usahaDisetujui($nama, $b->nama_usaha, $wa));
    }

    private function tolakSatu(Business $b, string $alasan, ?string $catatan = null): void
    {
        $b->update([
            'status_verifikasi' => 'rejected', 'alasan_penolakan' => $alasan,
            'verified_at' => null, 'verified_by' => auth()->id(),
            'catatan_internal' => $catatan ?? $b->catatan_internal,
        ]);
        AuditLog::catat('usaha.tolak', $b, "Menolak usaha {$b->nama_usaha}: {$alasan}");
        $this->kabari($b, fn ($nama, $wa) => Whatsapp::usahaDitolak($nama, $b->nama_usaha, $wa, $alasan));
    }

    private function kabari(Business $b, \Closure $kirim): void
    {
        if ($p = $b->alumniProfile) {
            $kirim($p->nama_lengkap, $p->no_wa);
        }
    }
}
