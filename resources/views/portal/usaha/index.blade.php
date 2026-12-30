@extends('layouts.portal')
@section('title', 'Usaha Saya')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Manajemen Data Usaha</h1><p class="text-sm text-slate-500">Kelola profil usaha dan pantau status verifikasi.</p></div>
    @can('create', \App\Models\Business::class)
        <a href="{{ route('portal.usaha.create') }}" class="inline-flex items-center gap-2 rounded-full bg-purple-900 px-5 py-2.5 text-sm font-semibold text-white"><x-icon name="plus" class="size-4" /> Tambah Usaha</a>
    @endcan
</div>

<x-ui.tabs :tabs="['semua' => 'Semua', 'approved' => 'Aktif', 'pending' => 'Menunggu', 'draft' => 'Draft', 'rejected' => 'Ditolak', 'suspended' => 'Disuspend']" :aktif="$tab" :hitung="$hitung" />

<form method="GET" class="my-4 flex gap-2"><input type="hidden" name="tab" value="{{ $tab }}">
    <input type="search" name="q" value="{{ request('q') }}" aria-label="Cari nama usaha" placeholder="Cari nama usaha…" class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm">
    <button class="rounded-xl bg-purple-900 px-5 py-2 text-sm font-semibold text-white">Cari</button></form>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" x-data="{ hapus: null }">
@forelse ($usaha as $b)
    @php $warna = $b->category?->warna() ?? '#581C87'; $kl = $b->kelengkapan(); @endphp
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="relative h-32">
            @if ($b->coverUrl())<img src="{{ $b->coverUrl() }}" alt="" class="size-full object-cover" loading="lazy">
            @else<div class="grid size-full place-items-center" style="background: linear-gradient(135deg, {{ $warna }}, {{ $warna }}99)"><x-icon name="store" class="size-10 text-white/80" /></div>@endif
            <x-ui.status :status="$b->status_verifikasi" class="absolute left-3 top-3 shadow-sm !bg-white" />
        </div>
        <div class="p-4">
            <h3 class="truncate font-bold text-slate-900">{{ $b->nama_usaha }}</h3>
            <p class="text-xs text-slate-500">{{ $b->category?->nama_kategori }} · {{ $b->kota_kabupaten ?? 'Lokasi belum diisi' }}</p>

            @if (in_array($b->status_verifikasi, ['rejected', 'suspended']) && ($b->alasan_penolakan || $b->alasan_suspend))
                <p class="mt-3 rounded-xl bg-red-50 p-2.5 text-xs text-red-800"><b>Catatan kurator:</b> {{ $b->alasan_penolakan ?? $b->alasan_suspend }}</p>
            @elseif ($b->status_verifikasi === 'pending')
                <p class="mt-3 rounded-xl bg-amber-50 p-2.5 text-xs text-amber-800">Menunggu pemeriksaan admin DAK.</p>
            @endif

            <div class="mt-3"><div class="mb-1 flex justify-between text-[11px] text-slate-500"><span>Kelengkapan profil</span><span>{{ $kl['persen'] }}%</span></div>
                <div class="h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-purple-700" style="width: {{ $kl['persen'] }}%"></div></div></div>

            <div class="mt-4 flex flex-wrap items-center gap-2 text-xs font-bold">
                @if ($b->status_verifikasi === 'approved')<a href="{{ $b->url() }}" class="rounded-full border border-slate-200 px-3 py-1.5 text-slate-700">Lihat</a>@endif
                @if ($b->status_verifikasi !== 'suspended')<a href="{{ route('portal.usaha.edit', $b) }}" class="rounded-full border border-slate-200 px-3 py-1.5 text-purple-900">Ubah</a>@endif
                @if (in_array($b->status_verifikasi, ['draft', 'rejected']))
                    <form method="POST" action="{{ route('portal.usaha.ajukan', $b) }}">@csrf<button class="rounded-full bg-purple-900 px-3 py-1.5 text-white">{{ $b->status_verifikasi === 'draft' ? 'Ajukan' : 'Ajukan Ulang' }}</button></form>
                @endif
                <button type="button" @click="hapus = { url: '{{ route('portal.usaha.destroy', $b) }}', nama: @js($b->nama_usaha) }" class="ml-auto text-red-600">Hapus</button>
            </div>
        </div>
    </article>
@empty
    <p class="col-span-full rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">Belum ada usaha pada tab ini.</p>
@endforelse

<div x-show="hapus" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-900/50 p-4">
    <form method="POST" :action="hapus?.url" @click.outside="hapus = null" class="w-full max-w-sm space-y-3 rounded-2xl bg-white p-6">
        @csrf @method('DELETE')
        <h3 class="text-lg font-bold text-slate-900">Hapus <span x-text="hapus?.nama"></span>?</h3>
        <p class="text-sm text-slate-500">Usaha akan hilang dari daftar dan peta. Usaha yang masih punya pesanan aktif, saldo, dana tertahan, atau pencairan yang belum selesai tidak bisa dihapus.</p>
        <div class="flex gap-2"><button type="button" @click="hapus = null" class="flex-1 rounded-full border border-slate-200 py-2.5 text-sm font-semibold">Batal</button>
            <button class="flex-1 rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Hapus</button></div>
    </form>
</div>
</div>
@endsection
