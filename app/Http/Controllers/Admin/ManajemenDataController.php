<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UbahAlumniRequest;
use App\Http\Requests\Admin\UbahUsahaRequest;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use App\Support\DampakPesanan;
use App\Support\FormUsaha;
use App\Support\Whatsapp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ManajemenDataController extends Controller
{
    private const MARKER = 'Akun pemilik disuspend';

    private const BUKAN_APPROVED = 'Status unggulan hanya untuk usaha terverifikasi dengan akun pemilik yang aktif.';

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['alumni', 'masyarakat', 'usaha']) ? $request->query('tab') : 'alumni';
        $q = $request->query('q');

        $data = match ($tab) {
            'alumni' => User::with('alumniProfile')->where('role', 'alumni')
                ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('email', 'like', "%{$q}%")
                    ->orWhereHas('alumniProfile', fn ($p) => $p->where('nama_lengkap', 'like', "%{$q}%")->orWhere('nim', 'like', "%{$q}%"))))
                ->latest()->paginate(10),
            'masyarakat' => User::with('masyarakat')->where('role', 'masyarakat')
                ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('email', 'like', "%{$q}%")
                    ->orWhereHas('masyarakat', fn ($p) => $p->where('nama', 'like', "%{$q}%"))))
                ->latest()->paginate(10),
            'usaha' => Business::with(['category', 'alumniProfile'])
                ->when($q, fn ($w) => $w->where('nama_usaha', 'like', "%{$q}%"))
                ->latest()->paginate(10),
        };

        return view('admin.data.index', [
            'tab' => $tab, 'data' => $data->withQueryString(),
            'hitung' => [
                'alumni' => User::where('role', 'alumni')->count(),
                'masyarakat' => User::where('role', 'masyarakat')->count(),
                'usaha' => Business::count(),
            ],
        ]);
    }

    public function suspendAkun(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:500']], ['alasan.required' => 'Alasan suspend wajib diisi.']);

        if ($user->isAdmin()) {
            return back()->with('error', 'Akun admin tidak dapat disuspend.');
        }
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menyuspend akun sendiri.');
        }

        $user->update(['status_akun' => 'suspended', 'suspended_at' => now(), 'alasan_suspend' => $data['alasan']]);

        // Usaha milik akun ini ikut disembunyikan dari peta.
        if ($profil = $user->alumniProfile) {
            $profil->businesses()->where('status_verifikasi', 'approved')->update([
                'status_verifikasi' => 'suspended', 'suspended_at' => now(), 'alasan_suspend' => self::MARKER,
            ]);
        }

        $pesanan = DampakPesanan::batalkanPending($user);
        AuditLog::catat('akun.suspend', $user, "Menyuspend akun {$user->email}: {$data['alasan']}.{$pesanan}");
        Whatsapp::akunDisuspend($user->display_name, $user->nomorWa(), $data['alasan']);

        return back()->with('success', "Akun {$user->email} disuspend.{$pesanan}");
    }

    public function aktifkanAkun(User $user): RedirectResponse
    {
        $user->update([
            'status_akun' => $user->role === 'alumni' && $user->status_verifikasi !== 'approved' ? 'pending' : 'active',
            'suspended_at' => null, 'alasan_suspend' => null,
        ]);

        if ($profil = $user->alumniProfile) {
            $profil->businesses()->where('status_verifikasi', 'suspended')->where('alasan_suspend', self::MARKER)->update([
                'status_verifikasi' => 'approved', 'suspended_at' => null, 'alasan_suspend' => null,
            ]);
        }

        AuditLog::catat('akun.aktifkan', $user, "Mengaktifkan kembali akun {$user->email}");

        return back()->with('success', "Akun {$user->email} diaktifkan kembali.");
    }

    public function suspendUsaha(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:500']], ['alasan.required' => 'Alasan suspend wajib diisi.']);

        if ($business->status_verifikasi !== 'approved') {
            return back()->with('error', 'Hanya usaha terverifikasi yang dapat disuspend.');
        }

        $business->update(['status_verifikasi' => 'suspended', 'suspended_at' => now(), 'alasan_suspend' => $data['alasan']]);
        $pesanan = DampakPesanan::batalkanPending($business);
        AuditLog::catat('usaha.suspend', $business, "Menyuspend usaha {$business->nama_usaha}: {$data['alasan']}.{$pesanan}");
        if ($p = $business->alumniProfile) {
            Whatsapp::akunDisuspend($p->nama_lengkap, $p->no_wa, "Usaha {$business->nama_usaha}: {$data['alasan']}");
        }

        return back()->with('success', "Usaha {$business->nama_usaha} disuspend.{$pesanan}");
    }

    public function aktifkanUsaha(Business $business): RedirectResponse
    {
        if ($business->status_verifikasi !== 'suspended') {
            return back()->with('error', 'Hanya usaha yang sedang disuspend yang dapat diaktifkan.');
        }
        if ($business->pemilikTidakAktif()) {
            return back()->with('error', 'Usaha tidak dapat diaktifkan karena akun pemiliknya disuspend atau sudah dihapus.');
        }

        $business->update(['status_verifikasi' => 'approved', 'suspended_at' => null, 'alasan_suspend' => null]);
        AuditLog::catat('usaha.aktifkan', $business, "Mengaktifkan kembali usaha {$business->nama_usaha}");

        return back()->with('success', "Usaha {$business->nama_usaha} diaktifkan kembali.");
    }

    // ---------------------------------------------------------------- Ubah data

    public function editAkun(User $user): View
    {
        abort_unless($user->role === 'alumni' && $user->alumniProfile, 404);

        return view('admin.data.alumni-form', ['akun' => $user, 'profil' => $user->alumniProfile]);
    }

    public function updateAkun(UbahAlumniRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'alumni' && $user->alumniProfile, 404);

        $profil = $user->alumniProfile;
        $user->fill($request->safe()->only(['email']));
        $profil->fill($request->safe()->only(['nama_lengkap', 'no_wa', 'nim', 'jenjang', 'prodi', 'tahun_masuk', 'tahun_lulus']));
        $kolom = [...array_keys($user->getDirty()), ...array_keys($profil->getDirty())];

        if (! $kolom) {
            return back()->with('info', 'Tidak ada data yang berubah.');
        }

        DB::transaction(function () use ($user, $profil, $kolom) {
            $user->save();
            $profil->save();
            // Hanya nama kolom yang dicatat, bukan nilainya, karena bisa berisi data pribadi.
            AuditLog::catat('alumni.ubah', $profil, "Mengubah data alumni #{$profil->id} (kolom: ".implode(', ', $kolom).')');
        });

        return redirect()->route('admin.data.index', ['tab' => 'alumni'])->with('success', "Data {$profil->nama_lengkap} diperbarui.");
    }

    public function editUsaha(Business $business): View
    {
        return view('portal.usaha.form', [...FormUsaha::data($business), 'olehAdmin' => true]);
    }

    /** Perubahan oleh admin tidak memicu verifikasi ulang. */
    public function updateUsaha(UbahUsahaRequest $request, Business $business): RedirectResponse
    {
        $lama = FormUsaha::potret($business);
        FormUsaha::isi($business, $request);
        $kolom = array_keys(array_diff_assoc(FormUsaha::potret($business), $lama));

        if (! $kolom) {
            return back()->with('info', 'Tidak ada data yang berubah.');
        }

        DB::transaction(function () use ($business, $kolom) {
            $business->save();
            AuditLog::catat('usaha.ubah', $business, "Mengubah data usaha #{$business->id} (kolom: ".implode(', ', $kolom).')');
        });

        return redirect()->route('admin.data.index', ['tab' => 'usaha'])->with('success', "Data usaha {$business->nama_usaha} diperbarui.");
    }

    // ---------------------------------------------------------------- Unggulan

    public function jadikanUnggulan(Business $business): RedirectResponse
    {
        if ($business->status_verifikasi !== 'approved' || $business->pemilikTidakAktif()) {
            return back()->with('error', self::BUKAN_APPROVED);
        }
        if (! $business->is_featured) {
            $business->update(['is_featured' => true]);
            AuditLog::catat('usaha.unggulan', $business, "Menjadikan usaha {$business->nama_usaha} sebagai unggulan");
        }

        return back()->with('success', "Usaha {$business->nama_usaha} menjadi usaha unggulan.");
    }

    public function cabutUnggulan(Business $business): RedirectResponse
    {
        if ($business->status_verifikasi !== 'approved') {
            return back()->with('error', self::BUKAN_APPROVED);
        }
        if ($business->is_featured) {
            $business->update(['is_featured' => false]);
            AuditLog::catat('usaha.cabut_unggulan', $business, "Mencabut status unggulan usaha {$business->nama_usaha}");
        }

        return back()->with('success', "Status unggulan {$business->nama_usaha} dicabut.");
    }

    // ---------------------------------------------------------------- Hapus (soft delete)

    public function hapusAkun(Request $request, User $user): RedirectResponse
    {
        $alasan = $this->alasanHapus($request);

        if ($user->isAdmin()) {
            return back()->with('error', 'Akun admin tidak dapat dihapus.');
        }

        $user->load('alumniProfile'); // di luar transaksi, supaya pembacaan pertama di dalamnya terjadi setelah semua terkunci

        $penghalang = DB::transaction(function () use ($user, $alasan) {
            // Dikunci dulu, supaya checkout dan pencairan yang sedang berjalan selesai sebelum dihitung.
            User::whereKey($user->id)->lockForUpdate()->first();
            $user->alumniProfile?->businesses()->orderBy('id')->lockForUpdate()->get();
            if ($penghalang = DampakPesanan::penghalangHapus($user, "Akun {$user->email}")) {
                return $penghalang;
            }
            $user->alumniProfile?->businesses()->delete(); // ikut hilang dari peta, direktori, dan landing
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            $user->forceFill(['remember_token' => null])->save();
            $user->delete();
            AuditLog::catat('akun.hapus', $user, "Menghapus akun {$user->email}: {$alasan}");

            return null;
        });

        return $penghalang ? back()->with('error', $penghalang) : back()->with('success', "Akun {$user->email} dihapus.");
    }

    public function hapusUsaha(Request $request, Business $business): RedirectResponse
    {
        $alasan = $this->alasanHapus($request);

        $penghalang = DB::transaction(function () use ($business, $alasan) {
            Business::whereKey($business->id)->lockForUpdate()->first();
            if ($penghalang = DampakPesanan::penghalangHapus($business, "Usaha {$business->nama_usaha}")) {
                return $penghalang;
            }
            $business->delete();
            AuditLog::catat('usaha.hapus', $business, "Menghapus usaha {$business->nama_usaha}: {$alasan}");

            return null;
        });

        return $penghalang ? back()->with('error', $penghalang) : back()->with('success', "Usaha {$business->nama_usaha} dihapus.");
    }

    private function alasanHapus(Request $request): string
    {
        return $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:400']], [
            'alasan.required' => 'Alasan penghapusan wajib diisi.',
            'alasan.min' => 'Alasan penghapusan minimal 5 karakter.',
            'alasan.max' => 'Alasan penghapusan maksimal 400 karakter.',
        ])['alasan'];
    }
}
