@extends('layouts.portal')
@section('title', 'Manajemen Data')
@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Manajemen Data & Suspend</h1>
    <p class="text-sm text-slate-500">Kelola akun dan usaha. Akun admin tidak dapat disuspend.</p>
</div>

<x-ui.tabs :tabs="['alumni' => 'Alumni', 'masyarakat' => 'Masyarakat', 'usaha' => 'Usaha']" :aktif="$tab" :hitung="$hitung" />

<form method="GET" class="my-4 flex gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari…" class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm">
    <button class="rounded-xl bg-purple-900 px-5 py-2 text-sm font-semibold text-white">Cari</button>
</form>
@error('alasan')<p class="mb-3 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>@enderror

<div x-data="{ modal: null }">
<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
    <table class="w-full min-w-[640px] text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr>
            <th class="px-4 py-3">{{ $tab === 'usaha' ? 'Usaha' : 'Pengguna' }}</th>
            <th class="px-4 py-3">{{ $tab === 'usaha' ? 'Pemilik' : 'Verifikasi' }}</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3 text-right">Aksi</th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($data as $row)
            @if ($tab === 'usaha')
                @php $susp = $row->status_verifikasi === 'suspended'; @endphp
                <tr>
                    <td class="px-4 py-3"><p class="font-semibold text-slate-900">{{ $row->nama_usaha }}</p><p class="text-xs text-slate-500">{{ $row->category?->nama_kategori }}</p></td>
                    <td class="px-4 py-3">{{ $row->alumniProfile?->nama_lengkap ?? '-' }}</td>
                    <td class="px-4 py-3"><x-ui.status :status="$row->status_verifikasi" />@if($susp && $row->alasan_suspend)<p class="mt-1 text-xs text-slate-500">{{ $row->alasan_suspend }}</p>@endif</td>
                    <td class="px-4 py-3 text-right">
                        @if ($susp)
                            <form method="POST" action="{{ route('admin.data.usaha.aktifkan', $row) }}">@csrf<button class="text-xs font-bold text-emerald-700">Aktifkan</button></form>
                        @elseif ($row->status_verifikasi === 'approved')
                            <button type="button" @click="modal = { url: '{{ route('admin.data.usaha.suspend', $row) }}', nama: @js($row->nama_usaha) }" class="text-xs font-bold text-red-700">Suspend</button>
                        @else<span class="text-xs text-slate-300">—</span>@endif
                    </td>
                </tr>
            @else
                @php
                    $nama = $tab === 'alumni' ? $row->alumniProfile?->nama_lengkap : $row->masyarakat?->nama;
                    $susp = $row->status_akun === 'suspended';
                @endphp
                <tr>
                    <td class="px-4 py-3"><p class="font-semibold text-slate-900">{{ $nama ?? '-' }}</p><p class="text-xs text-slate-500">{{ $row->email }}{{ $tab === 'alumni' ? ' · '.$row->alumniProfile?->nim : '' }}</p></td>
                    <td class="px-4 py-3"><x-ui.status :status="$row->status_verifikasi" /></td>
                    <td class="px-4 py-3"><x-ui.status :status="$susp ? 'suspended' : 'active'" />@if($susp && $row->alasan_suspend)<p class="mt-1 text-xs text-slate-500">{{ $row->alasan_suspend }}</p>@endif</td>
                    <td class="px-4 py-3 text-right">
                        @if ($row->isAdmin() || $row->id === auth()->id())<span class="text-xs text-slate-300">—</span>
                        @elseif ($susp)
                            <form method="POST" action="{{ route('admin.data.akun.aktifkan', $row) }}">@csrf<button class="text-xs font-bold text-emerald-700">Aktifkan</button></form>
                        @else
                            <button type="button" @click="modal = { url: '{{ route('admin.data.akun.suspend', $row) }}', nama: @js($nama ?? $row->email) }" class="text-xs font-bold text-red-700">Suspend</button>
                        @endif
                    </td>
                </tr>
            @endif
        @empty
            <tr><td colspan="4" class="p-8 text-center text-slate-400">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $data->links() }}</div>

<div x-show="modal" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-900/50 p-4" @keydown.escape.window="modal = null">
    <form method="POST" :action="modal?.url" @click.outside="modal = null" class="w-full max-w-md space-y-3 rounded-2xl bg-white p-6">
        @csrf
        <h3 class="text-lg font-bold text-slate-900">Suspend <span x-text="modal?.nama"></span>?</h3>
        <p class="text-sm text-slate-500">Alasan akan dikirim ke pemilik melalui WhatsApp dan dicatat di audit log.</p>
        <textarea name="alasan" rows="3" required minlength="5" placeholder="Alasan suspend" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
        <div class="flex gap-2">
            <button type="button" @click="modal = null" class="flex-1 rounded-full border border-slate-200 py-2.5 text-sm font-semibold">Batal</button>
            <button class="flex-1 rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Suspend</button>
        </div>
    </form>
</div>
</div>
@endsection
