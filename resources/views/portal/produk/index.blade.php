@extends('layouts.portal')
@section('title', 'Katalog Produk')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Katalog Produk</h1><p class="text-sm text-slate-500">Kelola katalog yang tampil di halaman usaha.</p></div>
    @if ($usaha && ! $terkunci)
        <a href="{{ route('portal.produk.create', $usaha) }}" class="inline-flex items-center gap-2 rounded-full bg-purple-900 px-5 py-2.5 text-sm font-semibold text-white"><x-icon name="plus" class="size-4" /> Tambah Produk</a>
    @endif
</div>
@include('portal.partials.pilih-usaha', ['rute' => 'portal.produk.index'])

@if ($usaha)
<div x-data="{ hapus: null }">
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($produk as $p)
            <article class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-4">
                <x-foto-produk :produk="$p" class="size-24 shrink-0 rounded-xl" />
                <div class="flex min-w-0 flex-1 flex-col">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="min-w-0 break-words text-sm font-bold text-slate-900">{{ $p->nama_produk }}</h2>
                        <x-ui.status :status="$p->is_active ? 'aktif' : 'nonaktif'" class="shrink-0" />
                    </div>
                    <p class="mt-0.5 text-sm font-semibold text-purple-900">{{ \App\Support\Rupiah::format($p->harga) }}</p>
                    <p class="mb-2 text-xs {{ $p->stock > 0 ? 'text-slate-500' : 'font-semibold text-red-700' }}">{{ $p->stock > 0 ? 'Stok '.number_format($p->stock, 0, ',', '.') : 'Stok habis' }} · {{ $p->fotoProducts->count() }} foto</p>
                    <div class="mt-auto">
                    @unless ($terkunci)
                        <div class="flex flex-wrap items-center gap-3 text-xs font-bold">
                            <a href="{{ route('portal.produk.edit', $p) }}" class="text-purple-800">Ubah</a>
                            <form method="POST" action="{{ route('portal.produk.status', $p) }}" class="flex">@csrf
                                <input type="hidden" name="is_active" value="{{ $p->is_active ? 0 : 1 }}">
                                <button class="{{ $p->is_active ? 'text-slate-600' : 'text-emerald-700' }}">{{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            <button type="button" @click="hapus = { url: '{{ route('portal.produk.destroy', $p) }}', nama: @js($p->nama_produk) }" class="text-red-700">Hapus</button>
                        </div>
                    @endunless
                    </div>
                </div>
            </article>
        @empty
            <p class="col-span-full rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">Belum ada produk untuk usaha ini.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $produk->links() }}</div>

<div x-show="hapus" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-900/50 p-4" @keydown.escape.window="hapus = null">
    <form method="POST" :action="hapus?.url" @click.outside="hapus = null" class="w-full max-w-sm space-y-3 rounded-2xl bg-white p-6">
        @csrf @method('DELETE')
        <h3 class="break-words text-lg font-bold text-slate-900">Hapus <span x-text="hapus?.nama"></span>?</h3>
        <p class="text-sm text-slate-500">Produk hilang dari halaman usaha dan pencarian. Riwayat pesanannya tetap tersimpan.</p>
        <div class="flex gap-2"><button type="button" @click="hapus = null" class="flex-1 rounded-full border border-slate-200 py-2.5 text-sm font-semibold">Batal</button>
            <button class="flex-1 rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Hapus</button></div>
    </form>
</div>
</div>
@endif
@endsection
