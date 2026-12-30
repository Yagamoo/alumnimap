@extends('layouts.app')
@section('title', 'Direktori Usaha Alumni')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Direktori Usaha Alumni</h1>
    <p class="mt-1 text-slate-500">Seluruh usaha terverifikasi alumni AMIKOM Yogyakarta.</p>

    <form method="GET" class="my-6 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" aria-label="Cari usaha atau produk" placeholder="Cari usaha atau produk…" class="min-w-52 flex-1 rounded-full border border-slate-200 px-5 py-2.5 text-sm">
        <select name="klaster" aria-label="Klaster" class="rounded-full border border-slate-200 px-4 py-2.5 text-sm">
            <option value="">Semua klaster</option>
            @foreach ($klaster as $k)<option value="{{ $k->slug }}" @selected(request('klaster') === $k->slug)>{{ $k->nama_kategori }}</option>@endforeach
        </select>
        <button class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-semibold text-white">Cari</button>
        <a href="{{ route('peta', request()->only(['q', 'klaster'])) }}" class="inline-flex items-center gap-1.5 rounded-full border border-purple-200 px-5 py-2.5 text-sm font-semibold text-purple-900"><x-icon name="map-pin" class="size-4" /> Lihat di peta</a>
    </form>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($usaha as $b)
            @php $warna = $b->category?->warna() ?? '#581C87'; @endphp
            <a href="{{ $b->url() }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-lg">
                <div class="relative h-40">
                    @if ($b->coverUrl())<img src="{{ $b->coverUrl() }}" alt="Foto {{ $b->nama_usaha }}" class="size-full object-cover" loading="lazy">
                    @else<div class="grid size-full place-items-center" style="background: linear-gradient(135deg, {{ $warna }}, {{ $warna }}99)"><x-icon name="store" class="size-12 text-white/80" /></div>@endif
                </div>
                <div class="p-4">
                    <h2 class="truncate font-bold text-slate-900">{{ $b->nama_usaha }}</h2>
                    <p class="text-xs text-slate-500">{{ $b->category?->nama_kategori }} · {{ $b->kota_kabupaten }}</p>
                    <p class="mt-2 text-xs text-slate-600">@if ($b->reviews_count)<span class="font-semibold text-amber-700">★ {{ number_format($b->reviews_avg_rating, 1) }}</span> ({{ $b->reviews_count }})@else Belum ada ulasan @endif</p>
                </div>
            </a>
        @empty
            <p class="col-span-full rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">Tidak ada usaha yang cocok.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $usaha->links() }}</div>
</section>
@endsection
