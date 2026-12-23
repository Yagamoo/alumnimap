@extends('layouts.app')
@section('title', 'Pesanan '.$pesanan->order_number)
@section('content')
@php $pending = $pesanan->status_pembayaran === 'pending'; $wa = $pesanan->business?->whatsappLink(); @endphp
<div class="mx-auto max-w-3xl space-y-5 px-4 py-8 sm:px-6">
    <div>
        <h1 class="break-words text-2xl font-extrabold text-slate-900">{{ $pesanan->order_number }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $pesanan->business?->nama_usaha }} · dibuat {{ $pesanan->created_at->translatedFormat('d M Y H:i') }}</p>
    </div>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <dl class="grid gap-4 text-sm sm:grid-cols-3">
            <div><dt class="mb-1 text-xs text-slate-500">Status pembayaran</dt><dd><x-ui.status :status="'bayar_'.$pesanan->status_pembayaran" /></dd></div>
            <div><dt class="mb-1 text-xs text-slate-500">Status pesanan</dt><dd><x-ui.status :status="'pesanan_'.$pesanan->status_pesanan" /></dd></div>
            @if ($pesanan->batas_bayar_at)<div><dt class="mb-1 text-xs text-slate-500">Batas bayar</dt><dd class="font-semibold text-slate-900">{{ $pesanan->batas_bayar_at->translatedFormat('d M Y H:i') }} WIB</dd></div>@endif
        </dl>
        @if ($pending)
            <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900"><b>Pembayaran segera tersedia.</b> Tombol bayar belum ada di versi ini. Pesanan yang tidak dibayar sampai batas waktu dibatalkan otomatis.</p>
        @elseif ($pesanan->status_pesanan === 'dibatalkan')
            <p class="mt-4 rounded-xl bg-slate-100 p-3 text-sm text-slate-700">{{ $pesanan->status_pembayaran === 'expire' ? 'Batas bayar sudah lewat, jadi pesanan ini dibatalkan otomatis.' : 'Pesanan ini sudah dibatalkan.' }}</p>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 font-bold text-slate-900">Barang</h2>
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($pesanan->items as $i)
                <li class="flex justify-between gap-3 py-2.5"><span class="min-w-0"><span class="block break-words font-semibold text-slate-900">{{ $i->nama_produk }}</span><span class="text-xs text-slate-500">{{ $i->jumlah }} × {{ \App\Support\Rupiah::format($i->harga_satuan) }}</span></span><span class="shrink-0 font-semibold">{{ \App\Support\Rupiah::format($i->subtotal) }}</span></li>
            @endforeach
        </ul>
        <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ \App\Support\Rupiah::format($pesanan->total_harga) }}</dd></div>
            @if ((int) $pesanan->diskon_nominal)<div class="flex justify-between gap-3 text-emerald-700"><dt class="min-w-0 break-words">Diskon{{ $pesanan->promoVoucher ? " ({$pesanan->promoVoucher->kode_promo})" : '' }}</dt><dd class="shrink-0">-{{ \App\Support\Rupiah::format($pesanan->diskon_nominal) }}</dd></div>@endif
            <div class="flex justify-between text-base font-extrabold text-slate-900"><dt>Total</dt><dd>{{ \App\Support\Rupiah::format($pesanan->total_bayar) }}</dd></div>
        </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
        <h2 class="mb-3 font-bold text-slate-900">Penyerahan</h2>
        <p class="font-semibold text-slate-900">{{ $pesanan->metode_penyerahan === 'kurir' ? 'Kirim lewat kurir' : 'Ambil di tempat' }}</p>
        @if ($pesanan->alamat_pengiriman)<p class="mt-1 whitespace-pre-line break-words text-slate-600">{{ $pesanan->alamat_pengiriman }}</p>@endif
        <p class="mt-2 text-slate-600">{{ $pesanan->nama_pembeli }} · +{{ $pesanan->no_wa_pembeli }}</p>
        @if ($pesanan->catatan_pembeli)<p class="mt-2 whitespace-pre-line break-words text-slate-600"><b>Catatan:</b> {{ $pesanan->catatan_pembeli }}</p>@endif
        @if ($pesanan->metode_penyerahan === 'kurir')<p class="mt-3 text-xs text-slate-500">Ongkir belum termasuk total dan disepakati dengan penjual lewat WhatsApp.</p>@endif
    </section>

    <div class="flex flex-wrap gap-3">
        @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="rounded-full border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700">Hubungi Penjual</a>@endif
        @if ($pending)
            <form method="POST" action="{{ route('pesanan.batalkan', $pesanan) }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf
                <button class="rounded-full border border-red-200 px-5 py-2.5 text-sm font-semibold text-red-600">Batalkan Pesanan</button></form>
        @endif
    </div>
</div>
@endsection
