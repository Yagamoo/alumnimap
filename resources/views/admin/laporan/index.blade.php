@extends('layouts.portal')
@section('title', 'Laporan & Moderasi')
@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Laporan & Moderasi</h1>
    <p class="text-sm text-slate-500">Tinjau laporan masyarakat terhadap usaha.</p>
</div>
<x-ui.tabs :tabs="['aktif' => 'Aktif', 'selesai' => 'Selesai', 'diabaikan' => 'Diabaikan']" :aktif="$tab" :hitung="$hitung" />

@error('catatan_admin')<p class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>@enderror

<div class="mt-4 space-y-4">
@forelse ($daftar as $l)
    <article class="rounded-2xl border border-slate-200 bg-white p-5" x-data="{ aksi: 'selesai' }">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                @if ($l->business && ! $l->business->trashed())<a href="{{ $l->business->url() }}" target="_blank" class="font-bold text-slate-900 hover:text-purple-800">{{ $l->business->nama_usaha }}</a>
                @else<span class="font-bold text-slate-500">{{ $l->business?->nama_usaha }} (usaha dihapus)</span>@endif
                <p class="text-xs text-slate-500">Pemilik: {{ $l->business?->alumniProfile?->nama_lengkap ?? '-' }} · dilaporkan {{ $l->created_at?->diffForHumans() }} oleh {{ $l->user?->display_name }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">{{ $l->labelAlasan() }}</span>
                <x-ui.status :status="$l->status_laporan" />
            </div>
        </div>
        @if ($l->deskripsi_laporan)<p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">{{ $l->deskripsi_laporan }}</p>@endif
        @if ($l->catatan_admin)<p class="mt-2 text-xs text-slate-500"><b>Catatan admin:</b> {{ $l->catatan_admin }} — {{ $l->handler?->display_name }}</p>@endif

        @if (in_array($l->status_laporan, ['pending', 'investigasi']))
            <form method="POST" action="{{ route('admin.laporan.tindak', $l) }}" class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                @csrf
                <div class="flex flex-wrap gap-2">
                    <select name="aksi" aria-label="Tindakan" x-model="aksi" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @if ($l->status_laporan === 'pending')<option value="investigasi">Tandai investigasi</option>@endif
                        <option value="selesai">Selesai (valid, ditangani)</option>
                        <option value="abaikan">Abaikan (tidak valid)</option>
                        @if ($l->business?->status_verifikasi === 'approved' && ! $l->business->trashed())<option value="suspend_usaha">Suspend usaha</option>@endif
                        @if ($l->business?->alumniProfile?->user)<option value="suspend_akun">Suspend akun pemilik</option>@endif
                    </select>
                    <input type="text" name="catatan_admin" aria-label="Catatan admin" :required="aksi !== 'investigasi'" placeholder="Catatan admin" class="min-w-48 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <button class="rounded-xl bg-purple-900 px-5 py-2 text-sm font-semibold text-white">Terapkan</button>
                </div>
                @if ($l->business && ! $l->business->trashed())<p x-show="aksi === 'suspend_usaha'" x-cloak class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">{{ \App\Support\DampakPesanan::teks($l->business) }}</p>@endif
                @if ($pemilik = $l->business?->alumniProfile?->user)<p x-show="aksi === 'suspend_akun'" x-cloak class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">{{ \App\Support\DampakPesanan::teks($pemilik) }}</p>@endif
            </form>
        @endif
    </article>
@empty
    <p class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">Tidak ada laporan.</p>
@endforelse
</div>
<div class="mt-4">{{ $daftar->links() }}</div>
@endsection
