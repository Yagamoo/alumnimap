@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
@php
    $label = 'mb-1.5 block text-sm font-semibold text-slate-800';
    $input = 'w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:border-purple-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-100';
    $user = auth()->user();
@endphp
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
    <a href="{{ route('keranjang.index') }}" class="text-sm font-semibold text-purple-900 hover:underline">← Kembali ke keranjang</a>
    <h1 class="mt-2 text-2xl font-extrabold text-slate-900">Checkout</h1>
    <p class="mt-1 text-sm text-slate-500">Pesanan ke <b>{{ $usaha->nama_usaha }}</b></p>
    @if (session('berubah'))
        <div role="alert" class="mt-4 flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm font-medium text-amber-900"><x-icon name="alert" class="size-5 shrink-0" /> {{ session('berubah') }}</div>
    @endif

    <form method="POST" action="{{ route('checkout.store') }}" class="mt-6 grid gap-6 lg:grid-cols-3"
          x-data="{ metode: @js(old('metode_penyerahan', 'pickup')), kirim: false }" @submit="$event.submitter?.hasAttribute('formaction') || (kirim = true)" @pageshow.window="kirim = false">
        @csrf
        <input type="hidden" name="sidik" value="{{ $ringkasan['sidik'] }}">
        <input type="hidden" name="kunci" value="{{ $kunci }}">
        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
            <div><label class="{{ $label }}" for="nama_pembeli">Nama Pembeli *</label>
                <input id="nama_pembeli" name="nama_pembeli" value="{{ old('nama_pembeli', $user->display_name) }}" required maxlength="100" autocomplete="name" class="{{ $input }}">
                <x-form.error name="nama_pembeli" /></div>
            <div><label class="{{ $label }}" for="no_wa_pembeli">Nomor WhatsApp *</label>
                <input id="no_wa_pembeli" name="no_wa_pembeli" type="tel" value="{{ old('no_wa_pembeli', \App\Support\Phone::tampil($user->nomorWa())) }}" required maxlength="25" placeholder="0812 3456 7890" class="{{ $input }}">
                <p class="mt-1 text-xs text-slate-500">Penjual menghubungi Anda lewat nomor ini.</p>
                <x-form.error name="no_wa_pembeli" /></div>
            <fieldset><legend class="{{ $label }}">Cara Penyerahan *</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['pickup' => ['Ambil di tempat', 'Ambil sendiri di lokasi usaha.'], 'kurir' => ['Kirim lewat kurir', 'Ongkir disepakati lewat WhatsApp.']] as $nilai => [$judul, $ket])
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-3 has-checked:border-purple-400 has-checked:bg-purple-50">
                            <input type="radio" name="metode_penyerahan" value="{{ $nilai }}" x-model="metode" required @checked(old('metode_penyerahan', 'pickup') === $nilai) class="mt-0.5">
                            <span><span class="block text-sm font-semibold text-slate-900">{{ $judul }}</span><span class="text-xs text-slate-500">{{ $ket }}</span></span>
                        </label>
                    @endforeach
                </div>
                <x-form.error name="metode_penyerahan" /></fieldset>
            <div x-show="metode === 'kurir'" x-cloak><label class="{{ $label }}" for="alamat_pengiriman">Alamat Pengiriman *</label>
                <textarea id="alamat_pengiriman" name="alamat_pengiriman" rows="3" minlength="10" maxlength="500" :required="metode === 'kurir'" :disabled="metode !== 'kurir'" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan" class="{{ $input }}">{{ old('alamat_pengiriman') }}</textarea>
                <p class="mt-1 text-xs text-slate-500">10 sampai 500 karakter.</p>
                <x-form.error name="alamat_pengiriman" /></div>
            <div><label class="{{ $label }}" for="catatan_pembeli">Catatan untuk Penjual</label>
                <textarea id="catatan_pembeli" name="catatan_pembeli" rows="2" maxlength="500" class="{{ $input }}">{{ old('catatan_pembeli') }}</textarea>
                <x-form.error name="catatan_pembeli" /></div>
        </div>

        <aside class="h-fit space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold text-slate-900">Ringkasan</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($items as $i)
                    <li class="flex justify-between gap-3"><span class="min-w-0 break-words text-slate-600">{{ $i->product->nama_produk }} <span class="text-slate-400">× {{ $i->jumlah }}</span></span><span class="shrink-0 font-semibold text-slate-800">{{ \App\Support\Rupiah::format($i->subtotal()) }}</span></li>
                @endforeach
            </ul>
            <div class="border-t border-slate-100 pt-4"><label class="{{ $label }}" for="kode_promo">Kode Voucher</label>
                <div class="flex gap-2">
                    <input id="kode_promo" name="kode_promo" value="{{ old('kode_promo', $kode) }}" maxlength="50" autocomplete="off" class="{{ $input }} min-w-0 uppercase">
                    <button formaction="{{ route('checkout.hitung') }}" formnovalidate class="shrink-0 rounded-full border border-purple-200 px-4 text-sm font-bold text-purple-900">Terapkan</button>
                </div>
                @if ($errors->has('kode_promo'))<x-form.error name="kode_promo" />
                @elseif ($ringkasan['galat_voucher'])<p class="mt-1.5 text-xs font-medium text-red-600">{{ $ringkasan['galat_voucher'] }}</p>
                @elseif ($ringkasan['voucher'])<p class="mt-1.5 text-xs font-medium text-emerald-700">Voucher {{ $ringkasan['voucher']->kode_promo }} dipakai.</p>@endif
                @if ($ringkasan['galat_voucher'])<p class="mt-1 text-xs text-slate-500">Kosongkan kode untuk melanjutkan tanpa voucher.</p>@endif
            </div>
            <dl class="space-y-1.5 border-t border-slate-100 pt-4 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ \App\Support\Rupiah::format($ringkasan['subtotal']) }}</dd></div>
                @if ($ringkasan['diskon'])<div class="flex justify-between text-emerald-700"><dt>Diskon</dt><dd>-{{ \App\Support\Rupiah::format($ringkasan['diskon']) }}</dd></div>@endif
                <div class="flex justify-between text-base font-extrabold text-slate-900"><dt>Total</dt><dd>{{ \App\Support\Rupiah::format($ringkasan['total']) }}</dd></div>
            </dl>
            <p class="rounded-xl bg-purple-50 p-3 text-xs text-purple-900"><b>Ongkir belum termasuk total.</b> Untuk pengiriman kurir, ongkir disepakati langsung dengan penjual lewat WhatsApp.</p>
            <x-form.error name="sidik" /><x-form.error name="kunci" />
            <button :disabled="kirim" class="w-full rounded-full bg-purple-900 px-5 py-3 text-sm font-bold text-white hover:bg-purple-800 disabled:opacity-60"><span x-text="kirim ? 'Memproses...' : 'Buat Pesanan'">Buat Pesanan</span></button>
            <p class="text-center text-xs text-slate-500">Batas bayar {{ \App\Support\Checkout::JAM_BAYAR }} jam setelah pesanan dibuat.</p>
        </aside>
    </form>
</div>
@endsection
