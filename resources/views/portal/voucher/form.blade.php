@extends('layouts.portal')
@section('title', $voucher->exists ? 'Ubah Voucher' : 'Tambah Voucher')
@php
    $input = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-purple-700 focus:ring-purple-700';
    $label = 'mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500';
    $angka = fn ($kolom) => old($kolom, $voucher->{$kolom} === null ? '' : (int) $voucher->{$kolom});
    $waktu = fn ($kolom) => old($kolom, $voucher->{$kolom}?->format(\App\Http\Requests\Portal\VoucherRequest::FORMAT_WAKTU));
    $maks = \App\Support\Rupiah::MAKS;
@endphp
@section('content')
<div class="mb-5">
    <a href="{{ route('portal.voucher.index', ['usaha' => $usaha->id]) }}" class="text-xs font-semibold text-purple-800">← Kembali ke daftar</a>
    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ $voucher->exists ? 'Ubah Voucher' : 'Tambah Voucher' }}</h1>
    <p class="text-sm text-slate-500">{{ $usaha->nama_usaha }}@if ($voucher->exists) · sudah terpakai {{ $voucher->jumlah_terpakai }} kali @endif</p>
</div>

<form method="POST" action="{{ $voucher->exists ? route('portal.voucher.update', $voucher) : route('portal.voucher.store', $usaha) }}" class="max-w-3xl space-y-5 rounded-2xl border border-slate-200 bg-white p-6"
      x-data="{ tipe: @js(old('tipe_diskon', $voucher->tipe_diskon)) }">
    @csrf @if ($voucher->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="{{ $label }}" for="kode_promo">Kode Voucher *</label>
            <input id="kode_promo" name="kode_promo" value="{{ old('kode_promo', $voucher->kode_promo) }}" required minlength="4" maxlength="20" autocomplete="off" class="{{ $input }} font-mono uppercase">
            <p class="mt-1 text-xs text-slate-500">4–20 huruf dan angka tanpa spasi. Otomatis menjadi huruf kapital.</p>
            <x-form.error name="kode_promo" /></div>
        <div><label class="{{ $label }}" for="tipe_diskon">Tipe Diskon *</label>
            <select id="tipe_diskon" name="tipe_diskon" x-model="tipe" required class="{{ $input }}"><option value="persentase">Persentase (%)</option><option value="nominal">Nominal (Rp)</option></select>
            <x-form.error name="tipe_diskon" /></div>
        <div><label class="{{ $label }}" for="nilai_diskon">Nilai Diskon <span x-text="tipe === 'persentase' ? '(%)' : '(Rp)'"></span> *</label>
            <input id="nilai_diskon" name="nilai_diskon" value="{{ $angka('nilai_diskon') }}" required inputmode="numeric" pattern="[0-9]*" title="Angka saja, tanpa titik" x-uang="tipe === 'persentase' ? { min: 1, max: 100, rupiah: false } : { min: 1000, max: {{ $maks }} }" class="{{ $input }}">
            <p class="mt-1 text-xs text-slate-500" x-text="tipe === 'persentase' ? 'Antara 1 dan 100.' : 'Minimal Rp 1.000. Titik pemisah angka ditulis otomatis.'"></p>
            <x-form.error name="nilai_diskon" /></div>
        <div x-show="tipe === 'persentase'"><label class="{{ $label }}" for="maks_potongan">Maksimal Potongan (Rp)</label>
            <input id="maks_potongan" name="maks_potongan" value="{{ $angka('maks_potongan') }}" :disabled="tipe !== 'persentase'" inputmode="numeric" pattern="[0-9]*" title="Angka saja, tanpa titik" x-uang="{ min: 1, max: {{ $maks }} }" class="{{ $input }}">
            <p class="mt-1 text-xs text-slate-500">Kosongkan jika tanpa batas.</p></div>
        <div><label class="{{ $label }}" for="min_pembelian">Minimal Pembelian (Rp)</label>
            <input id="min_pembelian" name="min_pembelian" value="{{ $angka('min_pembelian') }}" inputmode="numeric" pattern="[0-9]*" title="Angka saja, tanpa titik" x-uang="{ min: 0, max: {{ $maks }} }" class="{{ $input }}">
            <x-form.error name="min_pembelian" /></div>
        <div><label class="{{ $label }}" for="kuota_penggunaan">Kuota *</label>
            <input id="kuota_penggunaan" type="number" name="kuota_penggunaan" value="{{ $angka('kuota_penggunaan') }}" required min="{{ max(1, (int) $voucher->jumlah_terpakai) }}" max="1000000" step="1" class="{{ $input }}">
            <x-form.error name="kuota_penggunaan" /></div>
        <div><label class="{{ $label }}" for="tanggal_mulai">Mulai (WIB) *</label>
            <input id="tanggal_mulai" type="datetime-local" name="tanggal_mulai" value="{{ $waktu('tanggal_mulai') }}" required class="{{ $input }}">
            <x-form.error name="tanggal_mulai" /></div>
        <div><label class="{{ $label }}" for="tanggal_berakhir">Berakhir (WIB) *</label>
            <input id="tanggal_berakhir" type="datetime-local" name="tanggal_berakhir" value="{{ $waktu('tanggal_berakhir') }}" required class="{{ $input }}">
            <x-form.error name="tanggal_berakhir" /></div>
    </div>
    <x-form.error name="maks_potongan" />
    <div><label class="{{ $label }}" for="deskripsi_promo">Deskripsi</label>
        <textarea id="deskripsi_promo" name="deskripsi_promo" rows="2" maxlength="500" class="{{ $input }}">{{ old('deskripsi_promo', $voucher->deskripsi_promo) }}</textarea>
        <x-form.error name="deskripsi_promo" /></div>
    <fieldset><legend class="{{ $label }}">Status</legend>
        <div class="flex gap-5 text-sm">
            @foreach (['1' => 'Aktif', '0' => 'Nonaktif'] as $nilai => $teks)
                <label class="flex items-center gap-2"><input type="radio" name="is_active" value="{{ $nilai }}" @checked((string) old('is_active', (int) $voucher->is_active) === (string) $nilai) class="text-purple-900"> {{ $teks }}</label>
            @endforeach
        </div>
        <x-form.error name="is_active" /></fieldset>
    <button class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white">{{ $voucher->exists ? 'Simpan Perubahan' : 'Tambah Voucher' }}</button>
</form>
@endsection
