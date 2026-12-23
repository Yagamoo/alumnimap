@extends('layouts.app')
@section('title', 'Pesanan '.$pesanan->order_number)
@section('content')
@php
    $pending = $pesanan->status_pembayaran === 'pending';
    $token = $pesanan->payment?->snap_token;
    $lewat = $pesanan->sudahLewatBatas();
    $bisaBayar = $pending && ! $lewat && ! $pesanan->penanganan;
    $wa = $pesanan->business?->whatsappLink();
@endphp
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
        @if ($pesanan->penanganan)
            <div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800"><x-ui.status :status="$pesanan->penanganan" />
                <p class="mt-1.5">{{ $pesanan->penanganan === 'perlu_refund' ? $pesanan->penanganan_alasan.' Admin akan menghubungi Anda lewat WhatsApp untuk pengembalian dana.' : 'Pembayaran pesanan ini sedang ditinjau admin.' }}</p></div>
        @endif
        @if ($pending && $lewat)
            <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Batas bayar sudah lewat. Pembayaran Anda sedang diperiksa karena layanan pembayaran belum bisa dihubungi.</p>
        @elseif ($bisaBayar)
            @if ($pesanan->payment?->transaction_status === 'deny')
                <p role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800"><b>Pembayaran terakhir gagal.</b> Pesanan masih aktif. Coba lagi dengan kartu atau metode lain sebelum batas bayar.</p>
            @endif
            <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Selesaikan pembayaran sebelum batas bayar. Setelah itu pesanan dibatalkan otomatis.</p>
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
        @if ($bisaBayar)
            <form method="POST" action="{{ route('pesanan.bayar', $pesanan) }}">@csrf
                <button class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white hover:bg-purple-800">{{ $token ? 'Lanjutkan Pembayaran' : 'Bayar Sekarang' }}</button></form>
        @endif
        @if ($token && $pesanan->status_pembayaran !== 'settlement')
            <form id="cek-status" method="POST" action="{{ route('pesanan.cek-status', $pesanan) }}">@csrf
                <button class="rounded-full border border-purple-200 px-5 py-2.5 text-sm font-semibold text-purple-900">Cek Status Pembayaran</button></form>
        @endif
        @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="rounded-full border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700">Hubungi Penjual</a>@endif
        @if ($bisaBayar)
            <form method="POST" action="{{ route('pesanan.batalkan', $pesanan) }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf
                <button class="rounded-full border border-red-200 px-5 py-2.5 text-sm font-semibold text-red-600">Batalkan Pesanan</button></form>
        @endif
    </div>
</div>
@if (session('buka_snap') && $token && $bisaBayar)
    <p id="snap-gagal" hidden role="alert" class="mx-auto mb-8 max-w-2xl rounded-xl bg-red-50 p-3 text-sm text-red-800">Halaman pembayaran gagal dimuat. Periksa koneksi internet Anda, lalu tekan Lanjutkan Pembayaran lagi.</p>
    <script src="{{ config('midtrans.snap_url') }}/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script>
        // Hasil dari browser tidak dipercaya: apa pun hasilnya, server yang mengecek status ke Midtrans.
        window.addEventListener('load', () => {
            const cek = () => document.getElementById('cek-status').submit();
            if (! window.snap) return document.getElementById('snap-gagal').hidden = false;
            window.snap.pay(@js($token), { onSuccess: cek, onPending: cek, onError: cek, onClose: cek });
        });
    </script>
@endif
@endsection
