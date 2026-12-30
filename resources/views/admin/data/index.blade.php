@extends('layouts.portal')
@section('title', 'Manajemen Data')
@section('content')
@php
    $btn = 'inline-flex items-center justify-center whitespace-nowrap rounded-lg border px-2.5 py-1.5 text-xs font-bold shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-1';
    $btnUbah     = "$btn border-purple-200 bg-purple-50 text-purple-800 hover:bg-purple-100 focus:ring-purple-400";
    $btnSuspend  = "$btn border-red-300 bg-white text-red-700 hover:bg-red-50 focus:ring-red-400";
    $btnHapus    = "$btn border-red-600 bg-red-600 text-white hover:bg-red-700 focus:ring-red-400";
    $btnAktifkan = "$btn border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 focus:ring-emerald-400";
    $btnUnggulan = "$btn border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 focus:ring-amber-400";
@endphp

<div class="mb-4">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Manajemen Data</h1>
    <p class="text-sm text-slate-500">Kelola akun dan usaha. Akun admin tidak dapat disuspend atau dihapus.</p>
</div>

<x-ui.tabs :tabs="['alumni' => 'Alumni', 'masyarakat' => 'Masyarakat', 'usaha' => 'Usaha']" :aktif="$tab" :hitung="$hitung" />

<form method="GET" class="my-4 flex gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="search" name="q" value="{{ request('q') }}" aria-label="Cari di tab ini" placeholder="Cari…" class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm">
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
                    <td class="px-4 py-3"><p class="font-semibold text-slate-900">{{ $row->nama_usaha }}@if ($row->is_featured) <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700">★ Unggulan</span>@endif</p><p class="text-xs text-slate-500">{{ $row->category?->nama_kategori }}</p></td>
                    <td class="px-4 py-3">{{ $row->alumniProfile?->nama_lengkap ?? '-' }}</td>
                    <td class="px-4 py-3"><x-ui.status :status="$row->status_verifikasi" />@if($susp && $row->alasan_suspend)<p class="mt-1 text-xs text-slate-500">{{ $row->alasan_suspend }}</p>@endif</td>
                    <td class="px-4 py-3"><div class="flex items-center justify-end gap-1.5">
                        <a href="{{ route('admin.data.usaha.edit', $row) }}" class="{{ $btnUbah }}">Ubah</a>
                        @if ($row->status_verifikasi === 'approved')
                            <form method="POST" action="{{ route($row->is_featured ? 'admin.data.usaha.cabut-unggulan' : 'admin.data.usaha.unggulan', $row) }}" class="flex">@csrf @if ($row->is_featured) @method('DELETE') @endif
                                <button class="{{ $btnUnggulan }}">{{ $row->is_featured ? 'Cabut Unggulan' : 'Jadikan Unggulan' }}</button></form>
                        @endif
                        @if ($susp)
                            <form method="POST" action="{{ route('admin.data.usaha.aktifkan', $row) }}" class="flex">@csrf<button class="{{ $btnAktifkan }}">Aktifkan</button></form>
                        @elseif ($row->status_verifikasi === 'approved')
                            <button type="button" @click="modal = { jenis: 'suspend', dampak: @js(\App\Support\DampakPesanan::teks($row)), url: '{{ route('admin.data.usaha.suspend', $row) }}', nama: @js($row->nama_usaha) }" class="{{ $btnSuspend }}">Suspend</button>
                        @endif
                        <button type="button" @click="modal = { jenis: 'hapus', url: '{{ route('admin.data.usaha.hapus', $row) }}', nama: @js($row->nama_usaha) }" class="{{ $btnHapus }}">Hapus</button>
                    </div></td>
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
                    <td class="px-4 py-3"><div class="flex items-center justify-end gap-1.5">
                        @if ($tab === 'alumni' && $row->alumniProfile)<a href="{{ route('admin.data.akun.edit', $row) }}" class="{{ $btnUbah }}">Ubah</a>@endif
                        @if ($susp)
                            <form method="POST" action="{{ route('admin.data.akun.aktifkan', $row) }}" class="flex">@csrf<button class="{{ $btnAktifkan }}">Aktifkan</button></form>
                        @else
                            <button type="button" @click="modal = { jenis: 'suspend', dampak: @js(\App\Support\DampakPesanan::teks($row)), url: '{{ route('admin.data.akun.suspend', $row) }}', nama: @js($nama ?? $row->email) }" class="{{ $btnSuspend }}">Suspend</button>
                        @endif
                        <button type="button" @click="modal = { jenis: 'hapus', url: '{{ route('admin.data.akun.hapus', $row) }}', nama: @js($nama ?? $row->email) }" class="{{ $btnHapus }}">Hapus</button>
                    </div></td>
                </tr>
            @endif
        @empty
            <tr><td colspan="4" class="p-8 text-left text-slate-500 sm:text-center">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $data->links() }}</div>

<div x-show="modal" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-900/50 p-4" @keydown.escape.window="modal = null">
    <form method="POST" :action="modal?.url" @click.outside="modal = null" class="w-full max-w-md space-y-3 rounded-2xl bg-white p-6">
        @csrf
        <template x-if="modal?.jenis === 'hapus'"><input type="hidden" name="_method" value="DELETE"></template>
        <h3 class="text-lg font-bold text-slate-900"><span x-text="modal?.jenis === 'hapus' ? 'Hapus' : 'Suspend'"></span> <span x-text="modal?.nama"></span>?</h3>
        <p x-show="modal?.jenis === 'suspend'" class="text-sm text-slate-500">Alasan akan dikirim ke pemilik melalui WhatsApp dan dicatat di audit log.</p>
        <p x-show="modal?.jenis === 'suspend'" x-text="modal?.dampak" class="rounded-xl bg-amber-50 p-3 text-sm font-medium text-amber-900"></p>
        <p x-show="modal?.jenis === 'hapus'" class="rounded-xl bg-red-50 p-3 text-sm text-red-800">{{ $tab === 'usaha' ? 'Usaha akan hilang dari peta dan direktori.' : 'Akun tidak bisa login lagi dan usahanya hilang dari peta. Email dan NIM-nya tidak bisa didaftarkan ulang.' }} Ditolak selama masih ada pesanan aktif. Tidak ada tombol untuk mengembalikannya. Alasan dicatat di audit log.</p>
        <textarea name="alasan" aria-label="Alasan" rows="3" required minlength="5" maxlength="400" placeholder="Alasan (wajib, minimal 5 karakter)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
        <div class="flex gap-2">
            <button type="button" @click="modal = null" class="flex-1 rounded-full border border-slate-200 py-2.5 text-sm font-semibold">Batal</button>
            <button class="flex-1 rounded-full bg-red-600 py-2.5 text-sm font-bold text-white" x-text="modal?.jenis === 'hapus' ? 'Hapus' : 'Suspend'"></button>
        </div>
    </form>
</div>
</div>
@endsection
