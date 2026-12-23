@extends('layouts.app')
@section('title', 'Pesanan Saya')
@section('content')
<div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
    <h1 class="text-2xl font-extrabold text-slate-900">Pesanan Saya</h1>
    <ul class="mt-6 space-y-3">
        @forelse ($pesanan as $p)
            <li><a href="{{ route('pesanan.show', $p) }}" class="block rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-purple-300">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0"><p class="text-sm font-bold text-slate-900">{{ $p->order_number }}</p>
                        <p class="break-words text-xs text-slate-500">{{ $p->business?->nama_usaha }} · {{ $p->created_at->translatedFormat('d M Y H:i') }}</p></div>
                    <div class="flex flex-wrap gap-1.5"><x-ui.status :status="'bayar_'.$p->status_pembayaran" />@if ($p->status_pembayaran === 'settlement')<x-ui.status :status="'pesanan_'.$p->status_pesanan" />@endif @foreach ($p->masalahTerbuka->pluck('jenis')->unique() as $jenis)<x-ui.status :status="$jenis" />@endforeach</div>
                </div>
                <div class="mt-3 flex items-end justify-between gap-3 text-sm">
                    <p class="min-w-0 break-words text-slate-600">{{ $p->items->first()?->nama_produk }}@if ($p->items->count() > 1) <span class="text-slate-400">dan {{ $p->items->count() - 1 }} barang lain</span>@endif</p>
                    <b class="shrink-0 text-slate-900">{{ \App\Support\Rupiah::format($p->total_bayar) }}</b>
                </div>
                @if ($p->status_pembayaran === 'pending' && $p->batas_bayar_at)<p class="mt-2 text-xs font-medium text-amber-700">Bayar sebelum {{ $p->batas_bayar_at->translatedFormat('d M Y H:i') }} WIB</p>@endif
            </a></li>
        @empty
            <li class="rounded-2xl border border-dashed border-slate-300 p-10 text-center"><p class="font-semibold text-slate-700">Belum ada pesanan</p>
                <a href="{{ route('peta') }}" class="mt-4 inline-block rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white">Cari Usaha</a></li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $pesanan->links() }}</div>
</div>
@endsection
