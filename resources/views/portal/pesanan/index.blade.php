@extends('layouts.portal')
@section('title', 'Pesanan Masuk')
@section('content')
<div class="mb-4"><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pesanan Masuk</h1>
    <p class="text-sm text-slate-500">Pesanan yang sudah dibayar pembeli. Pesanan yang belum dibayar tidak ditampilkan.</p></div>
<x-ui.tabs :tabs="$daftarTab" :aktif="$tab" :hitung="$hitung" />
<ul class="mt-4 space-y-3">
    @forelse ($pesanan as $p)
        <li><a href="{{ route('portal.pesanan.show', $p) }}" class="block rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-purple-300">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0"><p class="text-sm font-bold text-slate-900">{{ $p->order_number }}</p>
                    <p class="break-words text-xs text-slate-500">{{ $p->business->nama_usaha }} · {{ $p->created_at->translatedFormat('d M Y H:i') }}</p></div>
                <div class="flex flex-wrap gap-1.5"><x-ui.status :status="'pesanan_'.$p->status_pesanan" />@foreach ($p->masalahTerbuka->pluck('jenis')->unique() as $jenis)<x-ui.status :status="$jenis" />@endforeach</div>
            </div>
            <p class="mt-3 break-words text-sm text-slate-600">{{ $p->items->first()?->nama_produk }}@if ($p->items->count() > 1) <span class="text-slate-400">dan {{ $p->items->count() - 1 }} barang lain</span>@endif</p>
            <div class="mt-1 flex items-end justify-between gap-3 text-sm">
                <p class="min-w-0 break-words text-xs text-slate-500">{{ $p->nama_pembeli }} · {{ $p->metode_penyerahan === 'kurir' ? 'Kirim lewat kurir' : 'Ambil di tempat' }}</p>
                <b class="shrink-0 text-slate-900">{{ \App\Support\Rupiah::format($p->total_bayar) }}</b>
            </div>
        </a></li>
    @empty
        <li class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400">Belum ada pesanan di sini.</li>
    @endforelse
</ul>
<div class="mt-4">{{ $pesanan->links() }}</div>
@endsection
