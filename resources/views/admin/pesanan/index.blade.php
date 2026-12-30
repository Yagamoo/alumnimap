@extends('layouts.portal')
@section('title', 'Pesanan Bermasalah')
@section('content')
@php
    $R = fn ($n) => \App\Support\Rupiah::format($n);
    $tombolKeputusan = [
        'setuju' => ['Setujui Pembatalan', 'bg-red-600 text-white'], 'tolak' => ['Tolak', 'border border-slate-300 text-slate-700'],
        'refund' => ['Catat Refund', 'bg-purple-900 text-white'], 'lanjut' => ['Selesai Ditinjau, Lanjutkan', 'bg-purple-900 text-white'],
        'perlu_refund' => ['Kembalikan Uang Ini', 'border border-purple-300 text-purple-900'], 'batalkan' => ['Batalkan Pesanan', 'bg-red-600 text-white'],
    ];
    $tombolStatus = ['diproses' => 'Tandai Diproses', 'siap_diambil' => 'Tandai Siap Diambil', 'dikirim' => 'Tandai Dikirim', 'selesai' => 'Selesaikan'];
    $kelasInput = 'w-full rounded-xl border border-slate-200 px-3 py-2 text-sm';
@endphp
<div class="mb-4"><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pesanan Bermasalah</h1>
    <p class="text-sm text-slate-500">Putuskan pembatalan, catat refund, dan urus pesanan milik penjual yang disuspend.</p></div>
<x-ui.tabs :tabs="$daftarTab" :aktif="$tab" :hitung="$hitung" />
@if ($errors->any())<p role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</p>@endif
@if ($tab === 'perlu_refund')<p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Refund dilakukan manual di luar aplikasi. Pastikan dulu di dashboard Midtrans bahwa uangnya benar-benar masuk, lalu catat di sini setelah dana dikirim.</p>@endif

<div class="mt-4 space-y-4">
@forelse ($daftar as $d)
    @php
        $m = $d instanceof \App\Models\MasalahPesanan ? $d : null;
        $o = $m ? $m->order : $d;
        $penjual = $o->business?->alumniProfile;
        $bisaBatal = $o->status_pembayaran === 'settlement' && in_array($o->status_pesanan, \App\Support\AlurPesanan::BISA_DIBATALKAN, true);
    @endphp
    <article class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0"><p class="font-bold text-slate-900">{{ $o->order_number }}</p>
                <p class="text-xs text-slate-500">Dibuat {{ $o->created_at->translatedFormat('d M Y H:i') }} · {{ $R($o->total_bayar) }}</p></div>
            <div class="flex flex-wrap gap-1.5"><x-ui.status :status="'bayar_'.$o->status_pembayaran" /><x-ui.status :status="'pesanan_'.$o->status_pesanan" />@if ($m && $tab === 'riwayat')<x-ui.status :status="$m->jenis" />@endif</div>
        </div>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            <div class="min-w-0 break-words"><dt class="text-xs text-slate-500">Pembeli</dt><dd>{{ $o->nama_pembeli }} · <a href="https://wa.me/{{ $o->no_wa_pembeli }}" target="_blank" rel="noopener" class="text-purple-800 underline">+{{ $o->no_wa_pembeli }}</a></dd></div>
            <div class="min-w-0 break-words"><dt class="text-xs text-slate-500">Penjual</dt><dd>{{ $o->business?->nama_usaha }}{{ $penjual ? ' · '.$penjual->nama_lengkap : '' }}@if ($penjual?->no_wa) · <a href="https://wa.me/{{ $penjual->no_wa }}" target="_blank" rel="noopener" class="text-purple-800 underline">+{{ $penjual->no_wa }}</a>@endif</dd></div>
            <div class="min-w-0 break-words"><dt class="text-xs text-slate-500">Barang</dt><dd>{{ $o->items->map(fn ($i) => "{$i->jumlah} × {$i->nama_produk}")->implode(', ') }}</dd></div>
            @if ($o->payment)<div class="min-w-0 break-words"><dt class="text-xs text-slate-500">Nomor di Midtrans</dt><dd>{{ $o->payment->midtrans_order_id }}</dd></div>@endif
        </dl>
        @if ($m)
            <p class="mt-3 break-words rounded-xl bg-slate-50 p-3 text-sm text-slate-700"><b>{{ $m->pengaju ? 'Alasan penjual:' : 'Masalah:' }}</b> {{ $m->alasan }} <span class="block text-xs text-slate-500">{{ $m->created_at->translatedFormat('d M Y H:i') }}</span></p>
        @endif

        @if ($tab === 'riwayat')
            <p class="mt-2 break-words rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900"><b>{{ \App\Models\MasalahPesanan::KEPUTUSAN[$m->keputusan] ?? 'Selesai' }}{{ $m->tanggal_refund ? ' tanggal '.$m->tanggal_refund->translatedFormat('d M Y') : '' }}.</b> {{ $m->catatan }}
                <span class="block text-xs text-emerald-800">{{ $m->penyelesai?->display_name ?? 'Sistem' }} · {{ $m->diselesaikan_at?->translatedFormat('d M Y H:i') }}</span></p>
        @elseif ($m)
            <form method="POST" action="{{ route('admin.pesanan.putuskan', $m) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">@csrf
                @if ($m->jenis === 'perlu_refund')
                    <label class="block text-xs font-semibold text-slate-600 sm:max-w-56">Tanggal refund<input type="date" name="tanggal_refund" required value="{{ now()->toDateString() }}" min="{{ $o->created_at->toDateString() }}" max="{{ now()->toDateString() }}" class="{{ $kelasInput }} mt-1"></label>
                @endif
                <label class="block text-xs font-semibold text-slate-600">Catatan admin {{ ['perlu_refund' => '(terlihat oleh pembeli)', 'permintaan_batal' => '(terlihat oleh penjual, dan pembeli jika disetujui)'][$m->jenis] ?? '(terlihat oleh pembeli jika pesanan dibatalkan)' }}<textarea name="catatan" rows="2" required minlength="5" maxlength="400" class="{{ $kelasInput }} mt-1"></textarea></label>
                <div class="flex flex-wrap gap-2">
                    @foreach ($m->pilihan() as $k)
                        @continue($k === 'batalkan' && ! $bisaBatal)
                        <button name="keputusan" value="{{ $k }}" class="rounded-full px-5 py-2 text-sm font-semibold {{ $tombolKeputusan[$k][1] }}">{{ $tombolKeputusan[$k][0] }}</button>
                    @endforeach
                </div>
            </form>
        @else
            @php $menahan = $o->masalahTerbuka->whereIn('jenis', \App\Models\MasalahPesanan::MENAHAN)->isNotEmpty(); $lanjut = \App\Support\AlurPesanan::berikutnya($o); @endphp
            <div class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                @if ($menahan)<p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Pesanan ini juga punya masalah yang belum diputuskan. Putuskan dulu di tab lain, atau batalkan pesanannya.</p>
                @elseif ($lanjut)
                    <form method="POST" action="{{ route('admin.pesanan.status', $o) }}">@csrf<input type="hidden" name="status" value="{{ $lanjut }}">
                        <button class="rounded-full bg-purple-900 px-5 py-2 text-sm font-semibold text-white">{{ $tombolStatus[$lanjut] }}</button></form>
                @endif
                @if ($bisaBatal)
                    <form method="POST" action="{{ route('admin.pesanan.batalkan', $o) }}" class="flex flex-col gap-2 sm:flex-row">@csrf
                        <input type="text" name="alasan" required minlength="5" maxlength="400" aria-label="Alasan pembatalan" placeholder="Alasan pembatalan (terlihat oleh pembeli)" class="{{ $kelasInput }}">
                        <button class="shrink-0 rounded-full bg-red-600 px-5 py-2 text-sm font-semibold text-white">Batalkan Pesanan</button></form>
                @endif
            </div>
        @endif
    </article>
@empty
    <p class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">Tidak ada pesanan di tab ini.</p>
@endforelse
</div>
<div class="mt-4">{{ $daftar->links() }}</div>
@endsection
