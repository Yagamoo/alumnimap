<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $log = AuditLog::with('user.alumniProfile')
            ->when($request->query('aksi'), fn ($q, $v) => $q->where('aksi', $v))
            ->when($request->query('q'), fn ($q, $v) => $q->where('keterangan', 'like', "%{$v}%"))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.audit.index', ['log' => $log, 'aksiList' => AuditLog::AKSI]);
    }
}
