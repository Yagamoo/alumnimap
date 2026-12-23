<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use App\Support\Whatsapp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManajemenDataController extends Controller
{
    private const MARKER = 'Akun pemilik disuspend';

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

        AuditLog::catat('akun.suspend', $user, "Menyuspend akun {$user->email}: {$data['alasan']}");
        Whatsapp::akunDisuspend($user->display_name, $user->nomorWa(), $data['alasan']);

        return back()->with('success', "Akun {$user->email} disuspend.");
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
        AuditLog::catat('usaha.suspend', $business, "Menyuspend usaha {$business->nama_usaha}: {$data['alasan']}");
        if ($p = $business->alumniProfile) {
            Whatsapp::akunDisuspend($p->nama_lengkap, $p->no_wa, "Usaha {$business->nama_usaha}: {$data['alasan']}");
        }

        return back()->with('success', "Usaha {$business->nama_usaha} disuspend.");
    }

    public function aktifkanUsaha(Business $business): RedirectResponse
    {
        if ($business->status_verifikasi !== 'suspended') {
            return back()->with('error', 'Hanya usaha yang sedang disuspend yang dapat diaktifkan.');
        }
        if ($business->pemilikDisuspend()) {
            return back()->with('error', 'Akun pemilik usaha ini masih disuspend. Aktifkan akunnya terlebih dahulu.');
        }

        $business->update(['status_verifikasi' => 'approved', 'suspended_at' => null, 'alasan_suspend' => null]);
        AuditLog::catat('usaha.aktifkan', $business, "Mengaktifkan kembali usaha {$business->nama_usaha}");

        return back()->with('success', "Usaha {$business->nama_usaha} diaktifkan kembali.");
    }
}
