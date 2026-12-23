<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlumniProfile;
use App\Models\AuditLog;
use App\Support\Whatsapp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VerifikasiAlumniController extends Controller
{
    private const TAB = ['menunggu' => 'pending', 'terverifikasi' => 'approved', 'ditolak' => 'rejected'];

    private const BUKAN_PENDING = 'Hanya alumni yang menunggu verifikasi yang dapat disetujui atau ditolak.';

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TAB) || $request->query('tab') === 'semua' ? $request->query('tab') : 'menunggu';

        $query = AlumniProfile::akunAda()->with('user')
            ->when(isset(self::TAB[$tab]), fn ($q) => $q->where('status_verifikasi', self::TAB[$tab]))
            ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($w) => $w
                ->where('nama_lengkap', 'like', "%{$kata}%")->orWhere('nim', 'like', "%{$kata}%")))
            ->when($request->query('prodi'), fn ($q, $v) => $q->where('prodi', $v))
            ->when($request->query('lulus'), fn ($q, $v) => $q->where('tahun_lulus', $v))
            ->orderByRaw("status_verifikasi = 'pending' desc")
            ->latest();

        $daftar = $query->paginate(8)->withQueryString();

        $terpilih = $request->query('pilih')
            ? AlumniProfile::akunAda()->with(['user', 'verifier.alumniProfile'])->find($request->query('pilih'))
            : null;
        $terpilih ??= $daftar->first()?->load(['user', 'verifier.alumniProfile']);

        $hitung = ['menunggu' => 0, 'terverifikasi' => 0, 'ditolak' => 0];
        foreach (AlumniProfile::akunAda()->select('status_verifikasi', DB::raw('count(*) as n'))->groupBy('status_verifikasi')->pluck('n', 'status_verifikasi') as $st => $n) {
            $kunci = array_search($st, self::TAB, true);
            if ($kunci) {
                $hitung[$kunci] = $n;
            }
        }
        $hitung['semua'] = array_sum($hitung);

        return view('admin.alumni.index', [
            'tab' => $tab,
            'daftar' => $daftar,
            'terpilih' => $terpilih,
            'hitung' => $hitung,
            'tahunLulus' => AlumniProfile::akunAda()->whereNotNull('tahun_lulus')->distinct()->orderByDesc('tahun_lulus')->pluck('tahun_lulus'),
        ]);
    }

    /** Pratinjau ijazah dari disk privat. */
    public function ijazah(AlumniProfile $profile)
    {
        abort_unless($profile->ijazahAda(), 404, 'Berkas ijazah tidak ditemukan di penyimpanan.');

        return Storage::disk('local')->response($profile->file_ijazah);
    }

    public function setujui(Request $request, AlumniProfile $profile): RedirectResponse
    {
        $data = $request->validate(['catatan_internal' => ['nullable', 'string', 'max:1000']]);
        if ($profile->status_verifikasi !== 'pending' || ! $profile->user) {
            return back()->with('error', self::BUKAN_PENDING);
        }
        $this->setujuiSatu($profile, $data['catatan_internal'] ?? null);

        return back()->with('success', "Alumni {$profile->nama_lengkap} disetujui.");
    }

    public function tolak(Request $request, AlumniProfile $profile): RedirectResponse
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
            'catatan_internal' => ['nullable', 'string', 'max:1000'],
        ], ['alasan_penolakan.required' => 'Alasan penolakan wajib diisi.', 'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.']);

        if ($profile->status_verifikasi !== 'pending' || ! $profile->user) {
            return back()->with('error', self::BUKAN_PENDING);
        }
        $this->tolakSatu($profile, $data['alasan_penolakan'], $data['catatan_internal'] ?? null);

        return back()->with('success', "Alumni {$profile->nama_lengkap} ditolak.");
    }

    public function massal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'aksi' => ['required', 'in:setujui,tolak'],
            'alasan_penolakan' => ['required_if:aksi,tolak', 'nullable', 'string', 'min:5', 'max:500'],
        ], ['ids.required' => 'Pilih minimal satu alumni.', 'alasan_penolakan.required_if' => 'Alasan penolakan wajib diisi.']);

        $profil = AlumniProfile::akunAda()->whereIn('id', $data['ids'])->where('status_verifikasi', 'pending')->get();
        foreach ($profil as $p) {
            $data['aksi'] === 'setujui' ? $this->setujuiSatu($p) : $this->tolakSatu($p, $data['alasan_penolakan']);
        }

        return back()->with('success', $profil->count().' alumni '.($data['aksi'] === 'setujui' ? 'disetujui' : 'ditolak').'.');
    }

    private function setujuiSatu(AlumniProfile $p, ?string $catatan = null): void
    {
        DB::transaction(function () use ($p, $catatan) {
            $p->update([
                'status_verifikasi' => 'approved', 'alasan_penolakan' => null,
                'verified_at' => now(), 'verified_by' => auth()->id(),
                'catatan_internal' => $catatan ?? $p->catatan_internal,
            ]);
            // Persetujuan ijazah tidak mencabut suspend akun.
            $p->user->update([
                'status_verifikasi' => 'approved',
                'status_akun' => $p->user->isSuspended() ? 'suspended' : 'active',
            ]);
            AuditLog::catat('alumni.setujui', $p, "Menyetujui alumni {$p->nama_lengkap} (NIM {$p->nim})");
        });
        Whatsapp::alumniDisetujui($p->nama_lengkap, $p->no_wa);
    }

    private function tolakSatu(AlumniProfile $p, string $alasan, ?string $catatan = null): void
    {
        DB::transaction(function () use ($p, $alasan, $catatan) {
            $p->update([
                'status_verifikasi' => 'rejected', 'alasan_penolakan' => $alasan,
                'verified_at' => now(), 'verified_by' => auth()->id(),
                'catatan_internal' => $catatan ?? $p->catatan_internal,
            ]);
            $p->user->update(['status_verifikasi' => 'rejected']);
            AuditLog::catat('alumni.tolak', $p, "Menolak alumni {$p->nama_lengkap} (NIM {$p->nim}): {$alasan}");
        });
        Whatsapp::alumniDitolak($p->nama_lengkap, $p->no_wa, $alasan);
    }
}
