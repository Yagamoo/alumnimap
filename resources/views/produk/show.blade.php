@extends('layouts.app')
@section('title', $produk->nama_produk.' dari '.$usaha->nama_usaha)
@section('content')
@php
    $foto = $produk->fotoUrls();
    $rp = \App\Support\Rupiah::format(...);
@endphp
@includeWhen(session('konfirmasi_ganti'), 'keranjang.konfirmasi-ganti', ['k' => session('konfirmasi_ganti')])
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
    <a href="{{ $usaha->url() }}#produk" class="text-sm font-semibold text-purple-900 hover:underline">← Semua produk {{ $usaha->nama_usaha }}</a>

    <div class="mt-4 grid grid-cols-1 gap-8 md:grid-cols-2">
        {{-- Galeri. Tanpa JavaScript, foto pertama tetap tampil. --}}
        <section aria-label="Foto produk" x-data="{ i: 0 }">
            <div class="relative aspect-square overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                @forelse ($foto as $url)
                    <img src="{{ $url }}" alt="Foto {{ $loop->iteration }} {{ $produk->nama_produk }}" class="absolute inset-0 size-full object-contain" x-show="i === {{ $loop->index }}" @if (! $loop->first) x-cloak loading="lazy" @endif>
                @empty
                    <div class="grid size-full place-items-center text-sm text-slate-500"><span class="text-center"><x-icon name="image" class="mx-auto mb-2 size-12" /> Belum ada foto</span></div>
                @endforelse
            </div>
            @if (count($foto) > 1)
                <div class="mt-3 grid grid-cols-5 gap-2">
                    @foreach ($foto as $url)
                        <button type="button" @click="i = {{ $loop->index }}" :aria-pressed="i === {{ $loop->index }}" aria-label="Lihat foto {{ $loop->iteration }} dari {{ count($foto) }}" class="overflow-hidden rounded-xl border-2" :class="i === {{ $loop->index }} ? 'border-purple-800' : 'border-transparent'">
                            <img src="{{ $url }}" alt="" class="aspect-square w-full object-cover"></button>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="min-w-0">
            <h1 class="break-words text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $produk->nama_produk }}</h1>
            <p class="mt-2 text-2xl font-extrabold text-purple-900">{{ $rp($produk->harga) }}</p>
            <p class="mt-2 text-sm">
                @if ($produk->stock > 0)<span class="text-slate-600">Stok {{ number_format($produk->stock, 0, ',', '.') }}</span>
                @else<span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">Stok habis</span>@endif
            </p>

            @if ($pemilik)
                <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Ini produk Anda sendiri, jadi tidak bisa dibeli dari akun ini. <a href="{{ route('portal.produk.edit', $produk) }}" class="font-bold text-purple-800">Ubah produk</a></p>
            @elseif ($bolehBeli && $produk->stock > 0)
                <form method="POST" action="{{ route('keranjang.tambah', $produk) }}" class="mt-5 flex flex-wrap items-end gap-3">
                    @csrf
                    <div><label for="jumlah" class="mb-1.5 block text-sm font-semibold text-slate-800">Jumlah</label>
                        <input id="jumlah" type="number" name="jumlah" value="1" min="1" max="{{ $produk->stock }}" step="1" required class="w-24 rounded-full border border-slate-200 px-3 py-3 text-center text-sm"></div>
                    <button class="flex flex-1 items-center justify-center gap-2 rounded-full bg-purple-900 px-6 py-3 text-sm font-bold text-white hover:bg-purple-800"><x-icon name="cart" class="size-4 shrink-0" /> Tambah ke Keranjang</button>
                </form>
                <x-form.error name="jumlah" />
            @endif

            <section class="mt-6 border-t border-slate-100 pt-5">
                <h2 class="mb-2 font-bold text-slate-900">Deskripsi</h2>
                <p class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-600">{{ $produk->deskripsi_produk ?: 'Penjual belum menambahkan deskripsi.' }}</p>
            </section>

            @include('produk.usaha')
        </div>
    </div>

    @if ($lain->isNotEmpty())
        <section class="mt-12">
            <h2 class="mb-4 text-lg font-bold text-slate-900">Produk Lain dari {{ $usaha->nama_usaha }}</h2>
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($lain as $p)
                    <a href="{{ $p->url() }}" class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white hover:shadow-md">
                        <x-foto-produk :produk="$p" class="aspect-[4/3] w-full" />
                        <span class="flex flex-1 flex-col p-3"><span class="line-clamp-2 break-words text-sm font-bold text-slate-900">{{ $p->nama_produk }}</span>
                            <span class="mt-auto pt-2 text-sm font-bold text-purple-900">{{ $rp($p->harga) }}</span>
                            @if ($p->stock < 1)<span class="text-xs font-semibold text-red-700">Stok habis</span>@endif</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
