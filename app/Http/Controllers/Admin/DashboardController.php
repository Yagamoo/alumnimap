<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlumniProfile;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessReport;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stat = [
            'alumni' => AlumniProfile::akunAda()->where('status_verifikasi', 'approved')->count(),
            'alumni_pending' => AlumniProfile::akunAda()->where('status_verifikasi', 'pending')->count(),
            'usaha' => Business::approved()->count(),
            'usaha_pending' => Business::where('status_verifikasi', 'pending')->count(),
            'laporan' => BusinessReport::whereIn('status_laporan', ['pending', 'investigasi'])->count(),
            'pengguna' => User::count(),
        ];

        return view('admin.dashboard', [
            'stat' => $stat,
            'antrianAlumni' => AlumniProfile::akunAda()->where('status_verifikasi', 'pending')->latest()->limit(3)->get(),
            'antrianUsaha' => Business::with(['category', 'alumniProfile'])->where('status_verifikasi', 'pending')->latest()->limit(3)->get(),
            'klaster' => BusinessCategory::withCount(['businesses as total' => fn ($q) => $q->approved()])->orderByDesc('total')->get(),
            'log' => AuditLog::with('user.alumniProfile')->latest()->limit(6)->get(),
            'laporan' => BusinessReport::with(['business', 'user'])->whereIn('status_laporan', ['pending', 'investigasi'])->latest()->limit(3)->get(),
        ]);
    }
}
