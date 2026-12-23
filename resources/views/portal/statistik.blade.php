@extends('layouts.portal')
@section('title', 'Statistik Usaha')
@section('content')
@php
    use App\Support\StatistikUsaha;
    $R = fn ($n) => \App\Support\Rupiah::format($n);
    $A = fn ($n) => number_format($n, 0, ',', '.');
    $T = fn ($t) => $t->translatedFormat('j M Y');
    $persen = fn (float $p) => str_replace(',0', '', number_format(abs($p), 1, ',', '.')).'%';
    $sampai = $periode['akhir']->subDay();
@endphp
<div class="mb-4"><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Statistik Usaha</h1>
    <p class="text-sm text-slate-500">Kunjungan, klik, penjualan, dan ulasan usaha Anda.</p></div>

@if ($daftar->isEmpty())
    <p class="rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">Belum ada usaha. Statistik tampil setelah Anda menambahkan usaha.</p>
@else
<form method="GET" action="{{ route('portal.statistik') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
    <label class="min-w-0 flex-1 text-xs font-semibold text-slate-600 sm:max-w-sm">Usaha
        <select name="usaha" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
            <option value="">Semua usaha saya</option>
            @foreach ($daftar as $b)
                <option value="{{ $b->id }}" @selected($b->is($usaha))>{{ $b->nama_usaha }}@if ($b->status_verifikasi === 'suspended') (disuspend)@endif</option>
            @endforeach
        </select></label>
    <div class="flex items-end gap-3">
        <label class="flex-1 text-xs font-semibold text-slate-600 sm:w-36">Rentang
            <select name="rentang" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900">
                @foreach (StatistikUsaha::RENTANG as $k => [$label])<option value="{{ $k }}" @selected($k === $rentang)>{{ $label }}</option>@endforeach
            </select></label>
        <button class="rounded-full bg-purple-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-purple-800">Tampilkan</button>
    </div>
</form>
<p class="mt-3 text-sm text-slate-600">{{ $T($periode['awal']) }} sampai {{ $T($sampai) }}, dibandingkan dengan {{ $T($periode['awalLalu']) }} sampai {{ $T($periode['awal']->subDay()) }}.</p>

<h2 class="mb-3 mt-8 text-lg font-bold text-slate-900">Interaksi</h2>
<div class="grid gap-4 xl:grid-cols-3">
    @foreach (StatistikUsaha::JENIS as $jenis => $judul)
        @php $i = $interaksi[$jenis]; @endphp
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="text-sm font-semibold text-slate-600">{{ $judul }}</h3>
            <p class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">{{ $A($i['total']) }}</p>
            <p class="mb-4 mt-1 text-xs text-slate-600">
                @if ($i['persen'] === null) Belum ada pembanding
                @elseif ($i['total'] === $i['lalu']) Sama dengan periode sebelumnya
                @else {{ $i['persen'] > 0 ? 'Naik' : 'Turun' }} {{ $persen($i['persen']) }} dari {{ $A($i['lalu']) }}
                @endif
            </p>
            <x-grafik-batang :judul="$judul" :titik="$i['titik']" :satuan="$periode['satuan']" :dari="$T($periode['awal'])" :sampai="$T($sampai)" />
        </section>
    @endforeach
</div>
<p class="mt-2 text-xs text-slate-500">Tiap pengunjung dihitung sekali per sesi. Tinggi batang tiap grafik memakai skalanya sendiri.</p>
<details class="mt-3 rounded-2xl border border-slate-200 bg-white">
    <summary class="cursor-pointer p-4 text-sm font-semibold text-purple-800">Lihat angka per {{ $periode['satuan'] }}</summary>
    <table class="w-full text-sm tabular-nums">
        <thead><tr class="border-t border-slate-200 text-xs text-slate-500">
            <th scope="col" class="px-4 py-2 text-left font-semibold">{{ $periode['satuan'] === 'hari' ? 'Tanggal' : 'Bulan' }}</th>
            @foreach (['Kunjungan', 'Rute', 'Kontak'] as $k)<th scope="col" class="px-4 py-2 text-right font-semibold">{{ $k }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($interaksi['view_profile']['titik'] as $n => $t)
                <tr class="border-t border-slate-100"><th scope="row" class="px-4 py-2 text-left font-normal text-slate-700">{{ $t['label'] }}</th>
                    @foreach (array_keys(StatistikUsaha::JENIS) as $jenis)<td class="px-4 py-2 text-right text-slate-900">{{ $A($interaksi[$jenis]['titik'][$n]['nilai']) }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</details>

<h2 class="mt-8 text-lg font-bold text-slate-900">Penjualan</h2>
<p class="mb-3 text-sm text-slate-600">Menurut tanggal pesanan dibuat. Hanya pesanan lunas yang tidak dibatalkan dan dananya tidak ditarik bank.</p>
@if (! $penjualan['pesanan'])
    <p class="rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">Belum ada penjualan dalam rentang ini.</p>
@else
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="text-sm font-semibold text-slate-600">Nilai penjualan</h3>
            <p class="mt-1 break-words text-3xl font-extrabold tracking-tight text-slate-900">{{ $R($penjualan['nilai']) }}</p>
            <dl class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ([
                    'Jumlah pesanan' => $A($penjualan['pesanan']), 'Rata-rata per pesanan' => $R($penjualan['rata']),
                    'Pesanan selesai' => $A($penjualan['selesai']), 'Masih diproses' => $A($penjualan['berjalan']), 'Total diskon voucher' => $R($penjualan['diskon']),
                ] as $label => $isi)
                    <div class="flex justify-between gap-4 py-2"><dt class="text-slate-600">{{ $label }}</dt><dd class="font-semibold tabular-nums text-slate-900">{{ $isi }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="text-sm font-semibold text-slate-600">Produk terlaris menurut jumlah barang</h3>
            <ol class="mt-3 space-y-3 text-sm">
                @foreach ($terlaris as $p)
                    <li><div class="flex justify-between gap-4"><span class="min-w-0 break-words text-slate-900">{{ $p['nama'] }}@if (! $usaha && $daftar->count() > 1)<span class="block text-xs text-slate-500">{{ $daftar[$p['business_id']]->nama_usaha }}</span>@endif</span>
                        <b class="shrink-0 tabular-nums text-slate-900">{{ $A($p['jumlah']) }}</b></div>
                        <div class="mt-1 h-2" aria-hidden="true"><div class="h-2 rounded-r bg-purple-800" style="width: {{ round($p['jumlah'] / $terlaris[0]['jumlah'] * 100, 1) }}%"></div></div></li>
                @endforeach
            </ol>
        </section>
    </div>
@endif
<p class="mt-3 text-sm text-slate-600">Nilai penjualan bukan saldo. Saldo hanya memuat pesanan yang sudah selesai lebih dari {{ config('pencairan.masa_tunggu_hari') }} hari, dikurangi pencairan.
    <a href="{{ route('portal.pencairan.index', $usaha ? ['usaha' => $usaha->id] : []) }}" class="font-semibold text-purple-800 underline">Lihat saldo di Pencairan Dana</a></p>

<h2 class="mt-8 text-lg font-bold text-slate-900">Ulasan</h2>
<p class="mb-3 text-sm text-slate-600">Semua ulasan sejak awal, tidak mengikuti rentang di atas.</p>
@if (! $ulasan['jumlah'])
    <p class="rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">Belum ada ulasan.</p>
@else
    <section class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:gap-10">
        <div><p class="text-3xl font-extrabold tracking-tight text-slate-900">{{ number_format($ulasan['rata'], 1, ',', '') }} <span class="text-base font-semibold text-slate-500">dari 5</span></p>
            <p class="mt-1 text-xs text-slate-600">{{ $A($ulasan['jumlah']) }} ulasan</p></div>
        <ul class="flex-1 space-y-2 text-sm sm:max-w-md">
            @foreach ($ulasan['sebaran'] as $bintang => $n)
                <li class="flex items-center gap-3"><span class="w-16 shrink-0 text-slate-600">{{ $bintang }} bintang</span>
                    <span class="h-2 flex-1" aria-hidden="true"><span class="block h-2 rounded-r bg-purple-800" style="width: {{ round($n / max($ulasan['sebaran']) * 100, 1) }}%"></span></span>
                    <b class="w-10 text-right tabular-nums text-slate-900">{{ $A($n) }}</b></li>
            @endforeach
        </ul>
    </section>
@endif
@endif
@endsection
