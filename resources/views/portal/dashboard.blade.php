@extends('layouts.portal')
@section('title', 'Dashboard Alumni')
@section('content')
@php $st = $profil->status_verifikasi; @endphp
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Halo, {{ \Illuminate\Support\Str::of($profil->nama_lengkap)->explode(' ')->first() }} 👋</h1>
        <p class="text-sm text-slate-500">{{ $profil->prodi }} · {{ $profil->badge }}</p>
    </div>
    @if ($st === 'approved')
        <a href="{{ route('portal.usaha.create') }}" class="inline-flex items-center gap-2 rounded-full bg-purple-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-purple-800"><x-icon name="plus" class="size-4" /> Tambah Usaha</a>
    @else
        <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-400" title="Tersedia setelah verifikasi disetujui"><x-icon name="lock" class="size-4" /> Tambah Usaha</span>
    @endif
</div>

@if ($st === 'pending')
    <div class="mb-6 flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><x-icon name="history" class="size-5 shrink-0" />
        <p><b>Verifikasi ijazah sedang diproses.</b> Tim DAK akan memeriksa berkas Anda. Anda bisa menambah usaha setelah disetujui.</p></div>
@elseif ($st === 'rejected')
    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
        <p><b>Verifikasi ditolak.</b> {{ $profil->alasan_penolakan }}</p>
        <a href="{{ route('portal.verifikasi-ulang') }}" class="mt-2 inline-block font-bold underline">Unggah ulang ijazah</a>
    </div>
@elseif ($st === 'approved')
    <div class="mb-6 flex gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><x-icon name="badge-check" class="size-5 shrink-0" />
        <p><b>Alumni terverifikasi.</b> Usaha Anda yang disetujui akan tampil di peta.</p></div>
@endif

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="Usaha Aktif" :nilai="$stat['aktif']" ikon="store" warna="emerald" :catatan="'dari '.$stat['usaha'].' usaha'" />
    <x-ui.stat label="Profil Dilihat" :nilai="$stat['dilihat']" ikon="eye" catatan="6 bulan terakhir" />
    <x-ui.stat label="Klik Rute / Kontak" :nilai="$stat['rute'].' / '.$stat['kontak']" ikon="navigation" warna="blue" catatan="6 bulan terakhir" />
    <x-ui.stat label="Rating Rata-rata" :nilai="$stat['ulasan'] ? number_format($stat['rating'], 1, ',', '') : '–'" ikon="star" warna="amber" :catatan="$stat['ulasan'].' ulasan'" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <h2 class="mb-4 font-bold text-slate-900">Profil Dilihat per Bulan</h2>
        @php $maks = max(1, $grafik->max('nilai')); @endphp
        <div class="flex h-44 items-end gap-3">
            @foreach ($grafik as $g)
                <div class="flex flex-1 flex-col items-center gap-1">
                    <span class="text-[11px] font-semibold text-slate-500">{{ $g['nilai'] }}</span>
                    <div class="w-full rounded-t-lg bg-purple-800/85" style="height: {{ max(4, $g['nilai'] / $maks * 100) }}%"></div>
                    <span class="text-[11px] text-slate-400">{{ $g['label'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 font-bold text-slate-900">Ulasan Terbaru</h2>
        @forelse ($ulasanTerbaru as $u)
            <div class="border-t border-slate-100 py-3 first:border-0">
                <p class="text-xs font-semibold text-slate-800">{{ $u->nama_pengulas }} <span class="text-amber-500">{{ str_repeat('★', (int) $u->rating) }}</span></p>
                <p class="line-clamp-2 text-xs text-slate-500">{{ $u->komentar }}</p>
                <p class="text-[11px] text-slate-400">{{ $u->business?->nama_usaha }}</p>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-slate-400">Belum ada ulasan.</p>
        @endforelse
    </section>
</div>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
    <div class="mb-3 flex items-center justify-between"><h2 class="font-bold text-slate-900">Usaha Saya</h2><a href="{{ route('portal.usaha.index') }}" class="text-xs font-semibold text-purple-800">Kelola semua</a></div>
    @forelse ($usaha as $b)
        <div class="flex items-center justify-between gap-3 border-t border-slate-100 py-3 first:border-0">
            <div class="min-w-0"><p class="truncate text-sm font-semibold text-slate-900">{{ $b->nama_usaha }}</p><p class="text-xs text-slate-500">{{ $b->category?->nama_kategori }}</p></div>
            <div class="flex items-center gap-3"><x-ui.status :status="$b->status_verifikasi" /><a href="{{ route('portal.usaha.edit', $b) }}" class="text-xs font-bold text-purple-800">Ubah</a></div>
        </div>
    @empty
        <p class="py-6 text-center text-sm text-slate-400">Belum ada usaha terdaftar.</p>
    @endforelse
</section>
@endsection
