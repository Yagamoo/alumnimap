<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusinessReport;
use App\Support\DampakPesanan;
use App\Support\Whatsapp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    private const TAB = ['aktif' => ['pending', 'investigasi'], 'selesai' => ['resolved'], 'diabaikan' => ['dismissed']];

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TAB) ? $request->query('tab') : 'aktif';

        $daftar = BusinessReport::with(['business.alumniProfile', 'user', 'handler'])
            ->whereIn('status_laporan', self::TAB[$tab])
            ->latest()->paginate(8)->withQueryString();

        $hitung = [];
        foreach (self::TAB as $k => $st) {
            $hitung[$k] = BusinessReport::whereIn('status_laporan', $st)->count();
        }

        return view('admin.laporan.index', compact('tab', 'daftar', 'hitung'));
    }

    public function tindak(Request $request, BusinessReport $report): RedirectResponse
    {
        $data = $request->validate([
            'aksi' => ['required', 'in:investigasi,selesai,abaikan,suspend_usaha,suspend_akun'],
            'catatan_admin' => ['required_unless:aksi,investigasi', 'nullable', 'string', 'min:5', 'max:1000'],
        ], ['catatan_admin.required_unless' => 'Catatan admin wajib diisi untuk tindakan ini.', 'catatan_admin.min' => 'Catatan admin minimal 5 karakter.']);

        $catatan = $data['catatan_admin'] ?? null;
        $usaha = $report->business;

        if ($data['aksi'] === 'suspend_usaha' && (! $usaha || $usaha->trashed() || $usaha->status_verifikasi !== 'approved')) {
            return back()->with('error', 'Hanya usaha terverifikasi yang dapat disuspend.');
        }
        if ($data['aksi'] === 'suspend_akun' && ! $usaha?->alumniProfile?->user) {
            return back()->with('error', 'Akun pemilik usaha ini sudah dihapus.');
        }

        $pesanan = '';
        $status = match ($data['aksi']) {
            'investigasi' => 'investigasi',
            'abaikan' => 'dismissed',
            default => 'resolved',
        };

        if ($data['aksi'] === 'suspend_usaha') {
            $usaha->update(['status_verifikasi' => 'suspended', 'suspended_at' => now(), 'alasan_suspend' => "Laporan: {$report->labelAlasan()}"]);
            $pesanan = DampakPesanan::batalkanPending($usaha);
            AuditLog::catat('usaha.suspend', $usaha, "Menyuspend usaha {$usaha->nama_usaha} karena laporan #{$report->id}.{$pesanan}");
        }

        if ($data['aksi'] === 'suspend_akun' && ($pemilik = $usaha?->alumniProfile?->user) && ! $pemilik->isAdmin()) {
            $pemilik->update(['status_akun' => 'suspended', 'suspended_at' => now(), 'alasan_suspend' => "Laporan: {$report->labelAlasan()}"]);
            $usaha->alumniProfile->businesses()->where('status_verifikasi', 'approved')->update([
                'status_verifikasi' => 'suspended', 'suspended_at' => now(), 'alasan_suspend' => 'Akun pemilik disuspend',
            ]);
            $pesanan = DampakPesanan::batalkanPending($pemilik);
            AuditLog::catat('akun.suspend', $pemilik, "Menyuspend akun {$pemilik->email} karena laporan #{$report->id}.{$pesanan}");
            Whatsapp::akunDisuspend($pemilik->display_name, $pemilik->nomorWa(), "Laporan: {$report->labelAlasan()}");
        }

        $report->update([
            'status_laporan' => $status, 'catatan_admin' => $catatan ?? $report->catatan_admin,
            'handled_by' => auth()->id(), 'handled_at' => now(),
        ]);
        AuditLog::catat('laporan.tindak', $report, "Laporan #{$report->id} ({$usaha?->nama_usaha}) → {$data['aksi']}");

        return back()->with('success', "Laporan diperbarui.{$pesanan}");
    }
}
