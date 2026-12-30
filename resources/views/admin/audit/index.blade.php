@extends('layouts.portal')
@section('title', 'Audit Log')
@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Audit Log</h1>
    <p class="text-sm text-slate-500">Rekam jejak tindakan admin dan pencairan dana oleh penjual.</p>
</div>
<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ request('q') }}" aria-label="Cari keterangan" placeholder="Cari keterangan…" class="min-w-52 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm">
    <select name="aksi" aria-label="Jenis aksi" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
        <option value="">Semua aksi</option>
        @foreach ($aksiList as $k => $m)<option value="{{ $k }}" @selected(request('aksi') === $k)>{{ $m[0] }}</option>@endforeach
    </select>
    <button class="rounded-xl bg-purple-900 px-5 py-2 text-sm font-semibold text-white">Terapkan</button>
</form>
<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
    <table class="w-full min-w-[640px] text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Pelaku</th><th class="px-4 py-3">Aksi</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">IP</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($log as $l)
            <tr>
                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ $l->created_at?->translatedFormat('d M Y H:i') }}</td>
                <td class="px-4 py-3">{{ $l->user?->display_name ?? 'Sistem' }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800">{{ $l->meta()[0] }}</td>
                <td class="px-4 py-3 text-slate-600">{{ $l->keterangan }}</td>
                <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $l->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-8 text-left text-slate-500 sm:text-center">Belum ada catatan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $log->links() }}</div>
@endsection
