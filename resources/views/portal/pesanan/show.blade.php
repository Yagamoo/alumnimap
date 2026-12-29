@extends('layouts.portal')
@section('title', 'Pesanan '.$pesanan->order_number)
@section('content')
@php
    $tombol = ['diproses' => 'Proses Pesanan', 'siap_diambil' => 'Tandai Siap Diambil', 'dikirim' => 'Tandai Dikirim', 'selesai' => 'Selesaikan Pesanan'];
    $batal = $pesanan->status_pesanan === 'dibatalkan';
    $langkah = \App\Support\AlurPesanan::LANGKAH[$pesanan->metode_penyerahan] ?? [];
    $namaLangkah = ['baru' => 'Dibayar', 'diproses' => 'Diproses', 'siap_diambil' => 'Siap diambil', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai'];
    $sampai = array_search($pesanan->status_pesanan, $langkah, true);
    $bisaAjukan = ! $tertahan && in_array($pesanan->status_pesanan, \App\Support\AlurPesanan::BISA_DIBATALKAN, true);
@endphp
<div class="max-w-3xl space-y-5" x-data="{ ajukan: @js($errors->has('alasan')) }">
    <div>
        <a href="{{ route('portal.pesanan.index') }}" class="text-sm font-semibold text-purple-800">← Pesanan Masuk</a>
        <div class="mt-2 flex flex-wrap items-center gap-2"><h1 class="break-words text-2xl font-extrabold text-slate-900">{{ $pesanan->order_number }}</h1><x-ui.status :status="'pesanan_'.$pesanan->status_pesanan" /></div>
        <p class="mt-1 text-sm text-slate-500">{{ $pesanan->business->nama_usaha }} · dibuat {{ $pesanan->created_at->translatedFormat('d M Y H:i') }}</p>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        @unless ($batal)
            <ol class="grid grid-cols-4 gap-2 text-center text-xs">
                @foreach ($langkah as $i => $l)
                    <li><span @class(['mb-1.5 block h-1.5 rounded-full', 'bg-purple-800' => $i <= $sampai, 'bg-slate-200' => $i > $sampai])></span>
                        <span @class(['block font-semibold', 'text-slate-900' => $i <= $sampai, 'text-slate-500' => $i > $sampai])>{{ $namaLangkah[$l] }}</span>
                        @if ($l !== 'baru' && ($waktu = $pesanan->{"{$l}_at"}))<span class="block text-slate-500">{{ $waktu->translatedFormat('d M H:i') }}</span>@endif</li>
                @endforeach
            </ol>
        @else
            <p class="rounded-xl bg-slate-100 p-3 text-sm text-slate-700">Pesanan ini dibatalkan. Stok sudah dikembalikan.</p>
        @endunless
        @if ($tertahan && ! $batal && $pesanan->status_pesanan !== 'selesai')<p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">{{ $tertahan }}</p>@endif
        @foreach ($pesanan->masalah->where('jenis', 'permintaan_batal')->where('status', 'selesai') as $m)
            <p class="mt-4 break-words rounded-xl bg-slate-50 p-3 text-sm text-slate-700"><b>{{ \App\Models\MasalahPesanan::KEPUTUSAN[$m->keputusan] ?? 'Selesai' }}.</b> {{ $m->catatan }}</p>
        @endforeach
        @if (! $tertahan && $berikutnya)
            <div class="mt-5 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('portal.pesanan.status', $pesanan) }}">@csrf<input type="hidden" name="status" value="{{ $berikutnya }}">
                    <button class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white hover:bg-purple-800">{{ $tombol[$berikutnya] }}</button></form>
                @if ($bisaAjukan)<button type="button" @click="ajukan = ! ajukan" class="rounded-full border border-red-200 px-5 py-2.5 text-sm font-semibold text-red-600">Ajukan Pembatalan</button>@endif
            </div>
        @endif
        @if ($bisaAjukan)
            <form x-show="ajukan" x-cloak method="POST" action="{{ route('portal.pesanan.ajukan-batal', $pesanan) }}" class="mt-4 space-y-2 border-t border-slate-100 pt-4">@csrf
                <label for="alasan" class="block text-sm font-semibold text-slate-800">Alasan pembatalan</label>
                <textarea id="alasan" name="alasan" rows="3" required minlength="5" maxlength="400" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">{{ old('alasan') }}</textarea>
                @error('alasan')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                <p class="text-xs text-slate-500">Admin yang memutuskan. Selama menunggu, pesanan ini tidak bisa dilanjutkan.</p>
                <button class="rounded-full bg-red-600 px-5 py-2.5 text-sm font-bold text-white">Kirim ke Admin</button>
            </form>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
        <h2 class="mb-3 font-bold text-slate-900">Pembeli dan penyerahan</h2>
        <p class="break-words font-semibold text-slate-900">{{ $pesanan->nama_pembeli }}</p>
        <a href="https://wa.me/{{ $pesanan->no_wa_pembeli }}" target="_blank" rel="noopener" class="text-purple-800 underline">+{{ $pesanan->no_wa_pembeli }}</a>
        <p class="mt-3 font-semibold text-slate-900">{{ $pesanan->metode_penyerahan === 'kurir' ? 'Kirim lewat kurir' : 'Ambil di tempat' }}</p>
        @if ($pesanan->alamat_pengiriman)<p class="mt-1 whitespace-pre-line break-words text-slate-600">{{ $pesanan->alamat_pengiriman }}</p>@endif
        @if ($pesanan->catatan_pembeli)<p class="mt-2 whitespace-pre-line break-words text-slate-600"><b>Catatan:</b> {{ $pesanan->catatan_pembeli }}</p>@endif
        @if ($pesanan->metode_penyerahan === 'kurir')<p class="mt-3 text-xs text-slate-500">Ongkir belum termasuk total. Sepakati dengan pembeli lewat WhatsApp.</p>@endif
    </section>
    @include('pesanan.barang')
</div>
@endsection
