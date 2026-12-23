@props(['status', 'jenis' => 'usaha'])
@php
    $peta = [
        'draft' => ['Draft', 'bg-slate-100 text-slate-600'],
        'pending' => ['Menunggu', 'bg-amber-50 text-amber-700'],
        'approved' => ['Terverifikasi', 'bg-emerald-50 text-emerald-700'],
        'rejected' => ['Ditolak', 'bg-red-50 text-red-700'],
        'suspended' => ['Disuspend', 'bg-red-100 text-red-800'],
        'active' => ['Aktif', 'bg-emerald-50 text-emerald-700'],
        'investigasi' => ['Investigasi', 'bg-blue-50 text-blue-700'],
        'resolved' => ['Selesai', 'bg-emerald-50 text-emerald-700'],
        'aktif' => ['Aktif', 'bg-emerald-50 text-emerald-700'],
        'nonaktif' => ['Nonaktif', 'bg-slate-100 text-slate-600'],
        'belum_mulai' => ['Belum mulai', 'bg-blue-50 text-blue-700'],
        'kedaluwarsa' => ['Kedaluwarsa', 'bg-red-50 text-red-700'],
        'kuota_habis' => ['Kuota habis', 'bg-amber-50 text-amber-700'],
        'dismissed' => ['Diabaikan', 'bg-slate-100 text-slate-600'],
    ];
    [$label, $kelas] = $peta[$status] ?? [ucfirst($status), 'bg-slate-100 text-slate-600'];
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold', $kelas]) }}>{{ $label }}</span>
