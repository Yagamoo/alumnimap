@extends('layouts.portal')
@section('title', 'Pencairan Dana')
@section('content')
@php $R = fn ($n) => \App\Support\Rupiah::format($n); @endphp
<div class="mb-4"><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pencairan Dana</h1>
    <p class="text-sm text-slate-500">Ajukan pengiriman hasil penjualan ke rekening Anda. Admin mentransfernya secara manual.</p></div>
@include('portal.partials.pilih-usaha', ['rute' => 'portal.pencairan.index', 'terkunci' => null])

@if ($usaha)
<div class="grid gap-3 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-xs font-semibold text-slate-500">Saldo tersedia</p>
        <p class="mt-2 break-words text-2xl font-extrabold tabular-nums {{ $saldo->tersedia < 0 ? 'text-red-700' : 'text-slate-900' }}">{{ $R($saldo->tersedia) }}</p></div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-xs font-semibold text-slate-500">Saldo tertahan</p>
        <p class="mt-2 break-words text-2xl font-extrabold tabular-nums text-slate-900">{{ $R($saldo->totalTertahan()) }}</p></div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-xs font-semibold text-slate-500">Sudah ditransfer</p>
        <p class="mt-2 break-words text-2xl font-extrabold tabular-nums text-slate-900">{{ $R($saldo->ditransfer) }}</p></div>
</div>

@if ($saldo->totalTertahan() || $saldo->tanpaTanggal['jumlah'])
    <section class="mt-3 rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-sm font-bold text-slate-900">Mengapa ada saldo tertahan?</h2>
        <ul class="mt-2 divide-y divide-slate-100 text-sm">
            @foreach ($saldo->tertahan as $k => $t)
                @continue(! $t['jumlah'])
                <li class="flex flex-wrap items-baseline justify-between gap-x-4 py-2"><span>{{ \App\Support\SaldoUsaha::ALASAN[$k] }} <span class="text-slate-500">({{ $t['jumlah'] }} pesanan)</span></span><b class="tabular-nums text-slate-900">{{ $R($t['nilai']) }}</b></li>
            @endforeach
            @if ($saldo->tanpaTanggal['jumlah'])
                <li class="flex flex-wrap items-baseline justify-between gap-x-4 py-2"><span>Tanggal selesai tidak tercatat, hubungi admin <span class="text-slate-500">({{ $saldo->tanpaTanggal['jumlah'] }} pesanan)</span></span><b class="tabular-nums text-slate-900">{{ $R($saldo->tanpaTanggal['nilai']) }}</b></li>
            @endif
        </ul>
        <p class="mt-2 text-xs text-slate-500">Pesanan masuk saldo tersedia {{ config('pencairan.masa_tunggu_hari') }} hari setelah selesai.</p>
    </section>
@endif

@if ($penghalang)<p class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">{{ $penghalang }}</p>@endif

@if ($aktif)
    <section class="mt-4 rounded-2xl border border-purple-200 bg-purple-50 p-5" x-data="{ batal: false }">
        <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-bold text-purple-950">Pengajuan {{ $R($aktif->jumlah) }}</h2><x-ui.status :status="'cair_'.$aktif->status" /></div>
        <p class="mt-1 break-words text-sm text-purple-900">{{ $aktif->nama_bank }} · {{ $aktif->nomorSamar() }} · {{ $aktif->nama_pemilik }}</p>
        @if ($aktif->status === 'diajukan')
            <p class="mt-2 text-sm text-purple-900">Menunggu admin. Anda masih bisa membatalkannya.</p>
            <button type="button" x-show="! batal" @click="batal = true" class="mt-3 rounded-full border border-red-300 bg-white px-5 py-2 text-sm font-semibold text-red-700">Batalkan Pengajuan</button>
            <form x-show="batal" x-cloak method="POST" action="{{ route('portal.pencairan.batalkan', $aktif) }}" class="mt-3 flex flex-wrap items-center gap-2">@csrf
                <span class="w-full text-sm font-semibold text-purple-950 sm:w-auto">Batalkan pengajuan ini?</span>
                <button type="button" @click="batal = false" class="rounded-full border border-slate-300 bg-white px-5 py-2 text-sm font-semibold">Tidak</button>
                <button class="rounded-full bg-red-600 px-5 py-2 text-sm font-semibold text-white">Ya, Batalkan</button></form>
        @else
            <p class="mt-2 text-sm text-purple-900">Admin sedang mentransfer dana ini, jadi pengajuannya tidak bisa dibatalkan lagi.</p>
        @endif
    </section>
@elseif (! $penghalang)
    @include('portal.pencairan.form')
@endif

<h2 class="mb-3 mt-8 text-lg font-bold text-slate-900">Riwayat</h2>
<div class="space-y-3">
    @forelse ($riwayat as $p)
        <article class="rounded-2xl border border-slate-200 bg-white p-4 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2"><b class="text-base tabular-nums text-slate-900">{{ $R($p->jumlah) }}</b><x-ui.status :status="'cair_'.$p->status" /></div>
            <p class="mt-1 break-words text-slate-600">{{ $p->nama_bank }} · {{ $p->nomorSamar() }} · {{ $p->nama_pemilik }}</p>
            <p class="text-xs text-slate-500">Diajukan {{ $p->diajukan_at->translatedFormat('d M Y H:i') }}</p>
            @if ($p->status === 'ditransfer')
                <p class="mt-2 break-words rounded-xl bg-emerald-50 p-3 text-emerald-900">Ditransfer {{ $p->tanggal_transfer->translatedFormat('d M Y') }}. Nomor referensi: {{ $p->nomor_referensi }}
                    @if ($p->bukti_transfer)<a href="{{ route('portal.pencairan.bukti', $p) }}" target="_blank" rel="noopener" class="mt-1 block font-semibold underline">Lihat bukti transfer</a>@endif</p>
            @elseif ($p->status === 'ditolak')
                <p class="mt-2 break-words rounded-xl bg-red-50 p-3 text-red-800">Alasan ditolak: {{ $p->alasan_penolakan }}</p>
            @elseif ($p->status === 'dibatalkan')
                <p class="mt-1 text-xs text-slate-500">Dibatalkan {{ $p->dibatalkan_at->translatedFormat('d M Y H:i') }}</p>
            @endif
        </article>
    @empty
        <p class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">Belum ada pencairan untuk usaha ini.</p>
    @endforelse
</div>
<div class="mt-4">{{ $riwayat->links() }}</div>
@endif
@endsection
