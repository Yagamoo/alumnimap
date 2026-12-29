@extends('layouts.portal')
@section('title', $produk->exists ? 'Ubah Produk' : 'Tambah Produk')
@php
    $input = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-purple-700 focus:ring-purple-700';
    $label = 'mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500';
    $sisa = \App\Models\Product::MAKS_FOTO - $produk->fotoProducts->count();
@endphp
@section('content')
<div class="mb-5">
    <a href="{{ route('portal.produk.index', ['usaha' => $usaha->id]) }}" class="text-xs font-semibold text-purple-800">← Kembali ke daftar</a>
    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ $produk->exists ? 'Ubah Produk' : 'Tambah Produk' }}</h1>
    <p class="text-sm text-slate-500">{{ $usaha->nama_usaha }}</p>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ $produk->exists ? route('portal.produk.update', $produk) : route('portal.produk.store', $usaha) }}" class="max-w-3xl space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
    @csrf @if ($produk->exists) @method('PUT') @endif
    <div><label class="{{ $label }}" for="nama_produk">Nama Produk *</label>
        <input id="nama_produk" name="nama_produk" value="{{ old('nama_produk', $produk->nama_produk) }}" required maxlength="150" class="{{ $input }}">
        <p class="mt-1 text-xs text-slate-500">Huruf, angka, dan spasi.</p>
        <x-form.error name="nama_produk" /></div>
    <div><label class="{{ $label }}" for="deskripsi_produk">Deskripsi</label>
        <textarea id="deskripsi_produk" name="deskripsi_produk" rows="4" maxlength="2000" class="{{ $input }}">{{ old('deskripsi_produk', $produk->deskripsi_produk) }}</textarea>
        <x-form.error name="deskripsi_produk" /></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="{{ $label }}" for="harga">Harga (Rp) *</label>
            <input id="harga" name="harga" value="{{ old('harga', $produk->exists ? (int) $produk->harga : '') }}" required inputmode="numeric" pattern="[0-9]*" title="Angka saja, tanpa titik" x-data x-uang="{ min: 100, max: {{ \App\Support\Rupiah::MAKS }} }" class="{{ $input }}">
            <p class="mt-1 text-xs text-slate-500">Minimal Rp 100, tanpa sen. Titik ribuan ditulis otomatis.</p>
            <x-form.error name="harga" /></div>
        <div><label class="{{ $label }}" for="stock">Stok *</label>
            <input id="stock" type="number" name="stock" value="{{ old('stock', $produk->stock) }}" required min="0" max="{{ \App\Http\Requests\Portal\ProdukRequest::MAKS_STOK }}" step="1" class="{{ $input }}">
            @if ($produk->exists)<input type="hidden" name="stock_awal" value="{{ old('stock_awal', $produk->stock) }}">@endif
            <p class="mt-1 text-xs text-slate-500">Isi 0 jika habis. Produk tetap tampil dengan label "Stok habis".</p>
            <x-form.error name="stock" /><x-form.error name="stock_awal" /></div>
    </div>
    <div><label class="{{ $label }}" for="foto">Tambah Foto (jpg, jpeg, png, maks. 2 MB per foto)</label>
        @if ($sisa > 0)
            <input id="foto" type="file" name="foto[]" multiple accept=".jpg,.jpeg,.png" class="block w-full text-sm">
            <p class="mt-1 text-xs text-slate-500">Maksimal {{ \App\Models\Product::MAKS_FOTO }} foto per produk. Bisa menambah {{ $sisa }} foto lagi.</p>
        @else<p class="text-sm text-slate-500">Sudah {{ \App\Models\Product::MAKS_FOTO }} foto. Hapus salah satu untuk menambah yang baru.</p>@endif
        <x-form.error name="foto" />
        @foreach ($errors->get('foto.*') as $pesan)<p class="mt-1.5 text-xs font-medium text-red-600">{{ $pesan[0] }}</p>@endforeach</div>
    <fieldset><legend class="{{ $label }}">Status</legend>
        <div class="flex gap-5 text-sm">
            @foreach (['1' => 'Aktif', '0' => 'Nonaktif'] as $nilai => $teks)
                <label class="flex items-center gap-2"><input type="radio" name="is_active" value="{{ $nilai }}" @checked((string) old('is_active', (int) $produk->is_active) === (string) $nilai) class="text-purple-900"> {{ $teks }}</label>
            @endforeach
        </div>
        <x-form.error name="is_active" /></fieldset>
    <button class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white">{{ $produk->exists ? 'Simpan Perubahan' : 'Tambah Produk' }}</button>
</form>

@if ($produk->fotoProducts->isNotEmpty())
    <section class="mt-5 max-w-3xl rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="font-bold text-slate-900">Foto Tersimpan ({{ $produk->fotoProducts->count() }})</h2>
        <p class="mb-3 text-xs text-slate-500">Menghapus foto langsung berlaku. Simpan dulu perubahan lain di atas.</p>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach ($produk->fotoProducts as $f)
                <div>
                    @if ($f->url())<img src="{{ $f->url() }}" alt="Foto {{ $loop->iteration }}" class="aspect-square w-full rounded-xl object-cover">
                    @else<div class="grid aspect-square place-items-center rounded-xl bg-slate-100 text-center text-xs text-slate-500">Berkas tidak ada</div>@endif
                    <form method="POST" action="{{ route('portal.produk.foto.destroy', [$produk, $f]) }}" onsubmit="return confirm('Hapus foto ini?')" class="mt-1 text-center">@csrf @method('DELETE')
                        <button class="text-xs font-bold text-red-700" aria-label="Hapus foto {{ $loop->iteration }}">Hapus</button></form>
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
