@extends('layouts.app')
@section('title', 'Eksplor Peta')
@push('head')
    <link rel="modulepreload" href="{{ Vite::asset('resources/js/leaflet-paket.js') }}">
@endpush
@section('content')
@php
    $konfig = [
        'url' => route('peta.data'),
        'interaksi' => route('usaha.interaksi', ['business' => '__ID__']),
        'ikon' => $ikon,
        'awal' => $awal,
    ];
@endphp
<div x-data="petaPublik(@js($konfig))" class="flex flex-col lg:h-[calc(100vh-4rem)] lg:flex-row">
    {{-- Panel kiri --}}
    <aside class="flex w-full flex-col border-slate-200 bg-white lg:w-[400px] lg:border-r">
        <div class="space-y-3 border-b border-slate-100 p-3 lg:p-4">
            <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                <h1 class="text-base font-extrabold text-slate-900 lg:text-lg">Eksplor Peta</h1>
                @guest<p class="text-xs text-slate-500">Baru di sini? <a href="{{ route('beranda') }}" class="font-bold text-purple-800 underline">Beranda</a> · <a href="{{ route('register') }}" class="font-bold text-purple-800 underline">Daftar</a></p>@endguest
            </div>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
                <input type="search" x-model="q" aria-label="Cari usaha" placeholder="Cari nama, produk, layanan, atau kota…" class="w-full rounded-full border border-slate-200 py-2.5 pl-10 pr-4 text-sm focus:border-purple-700 focus:ring-purple-700">
            </div>
            {{-- Di HP dan tablet, filter dan daftar usaha tertutup dulu supaya peta langsung terlihat. --}}
            <div class="grid grid-cols-2 gap-2 lg:hidden">
                <button type="button" @click="bukaPanel('filter')" :aria-expanded="panel === 'filter'" aria-controls="panel-filter" :class="panel === 'filter' ? 'border-purple-900 bg-purple-900 text-white' : 'border-slate-300 bg-white text-slate-700'" class="flex items-center justify-center gap-2 rounded-full border py-2 text-sm font-bold">
                    Filter <span x-show="jumlahFilter" x-text="jumlahFilter" class="rounded-full bg-amber-300 px-1.5 text-xs text-amber-950"></span></button>
                <button type="button" @click="bukaPanel('daftar')" :aria-expanded="panel === 'daftar'" aria-controls="panel-daftar" :class="panel === 'daftar' ? 'border-purple-900 bg-purple-900 text-white' : 'border-slate-300 bg-white text-slate-700'" class="rounded-full border py-2 text-sm font-bold">Daftar usaha (<span x-text="total">0</span>)</button>
            </div>
            <div id="panel-filter" class="space-y-3 lg:block" :class="panel !== 'filter' && 'hidden'">
            <div class="no-scrollbar -mx-1 flex gap-1.5 overflow-x-auto px-1">
                <button type="button" @click="klaster = ''" :class="klaster === '' ? 'bg-purple-900 text-white' : 'bg-slate-100 text-slate-600'" class="shrink-0 rounded-full px-3 py-1.5 text-xs font-bold">Semua</button>
                @foreach ($klaster as $k)
                    <button type="button" @click="klaster = '{{ $k->slug }}'" :class="klaster === '{{ $k->slug }}' ? 'text-white' : 'bg-slate-100 text-slate-600'"
                            :style="klaster === '{{ $k->slug }}' ? 'background: {{ $k->warna() }}' : ''" class="shrink-0 rounded-full px-3 py-1.5 text-xs font-bold">{{ $k->nama_kategori }}</button>
                @endforeach
            </div>
            <div class="flex gap-2">
                <select x-model="provinsi" aria-label="Provinsi" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="">Semua provinsi</option>
                    @foreach ($provinsi as $p)<option>{{ $p }}</option>@endforeach
                </select>
                <select x-model="urut" aria-label="Urutkan" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="relevan">Relevan</option><option value="rating">Rating</option><option value="terbaru">Terbaru</option>
                    <option value="jarak" x-bind:disabled="!lokasi">Terdekat</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" x-model="unggulan" class="rounded border-slate-300 text-purple-900"> Unggulan saja</label>

            <div class="rounded-xl bg-slate-50 p-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase text-slate-500">Dekat saya</span>
                    <button type="button" x-show="!lokasi" @click="gps()" class="inline-flex items-center gap-1 rounded-full bg-purple-900 px-3 py-1.5 text-xs font-bold text-white"><x-icon name="crosshair" class="size-3.5" /> Gunakan lokasi</button>
                    <button type="button" x-show="lokasi" x-cloak @click="hapusLokasi()" class="text-xs font-bold text-red-600">Matikan</button>
                </div>
                <div x-show="lokasi" x-cloak class="mt-2">
                    <label for="radius" class="text-xs text-slate-500">Radius <b x-text="radius"></b> km</label>
                    <input id="radius" type="range" :aria-valuetext="`${radius} km`" min="1" max="100" x-model.number="radius" class="w-full accent-purple-900">
                </div>
                <p x-show="gpsPesan" x-text="gpsPesan" class="mt-1 text-xs font-semibold text-red-600"></p>
            </div>
            </div>
        </div>

        <div class="items-center justify-between px-4 py-2 text-xs text-slate-500 lg:flex" :class="panel ? 'flex' : 'hidden'">
            <span><b x-text="total" class="text-slate-900"></b> usaha ditemukan <span x-show="loading">…</span></span>
            <button type="button" @click="resetFilter()" class="font-bold text-purple-800">Reset</button>
        </div>
        <p x-show="galat" x-cloak x-text="galat" class="mx-4 my-2 rounded-xl bg-red-50 p-3 text-xs text-red-700"></p>

        <div id="panel-daftar" class="max-h-[55vh] flex-1 overflow-y-auto px-4 pb-4 lg:block lg:max-h-none" :class="panel !== 'daftar' && 'hidden'">
            <template x-for="b in hasil" :key="b.id">
                <article :id="'usaha-' + b.id" @click="pilih(b)" class="mb-3 cursor-pointer overflow-hidden rounded-2xl border bg-white transition hover:shadow-md"
                         :class="terpilih && terpilih.id === b.id ? 'border-purple-700 ring-1 ring-purple-700' : 'border-slate-200'">
                    <div class="flex gap-3 p-3">
                        <div class="size-16 shrink-0 overflow-hidden rounded-xl" :style="`background:${b.warna}`">
                            <img x-show="b.cover || b.logo" :src="b.cover || b.logo" alt="" class="size-full object-cover" loading="lazy">
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1">
                                <h3 class="truncate text-sm font-bold text-slate-900" x-text="b.nama"></h3>
                                <span x-show="b.unggulan" class="rounded-full bg-amber-100 px-1.5 text-[10px] font-bold text-amber-700">★</span>
                            </div>
                            <p class="truncate text-xs text-slate-500"><span x-text="b.klaster"></span> · <span x-text="b.kota || '-'"></span></p>
                            <p class="mt-1 text-xs text-slate-600">
                                <span x-show="b.rating" class="font-semibold text-amber-700">★ <span x-text="b.rating"></span></span>
                                <span x-show="!b.rating" class="text-slate-500">Belum ada ulasan</span>
                                <span x-show="b.jarak !== null"> · <span x-text="b.jarak"></span> km</span>
                            </p>
                        </div>
                    </div>
                    <div x-show="terpilih && terpilih.id === b.id" x-cloak class="grid grid-cols-2 gap-2 border-t border-slate-100 p-3">
                        <a :href="b.url" class="rounded-full border border-slate-200 py-2 text-center text-xs font-bold text-slate-700">Profil Lengkap</a>
                        <button type="button" @click.stop="rute(b)" class="rounded-full bg-purple-900 py-2 text-xs font-bold text-white">Rute</button>
                    </div>
                </article>
            </template>
            <p x-show="!loading && !hasil.length && !galat" class="py-10 text-center text-sm text-slate-500">Tidak ada usaha yang cocok. Coba ubah filter.</p>
        </div>
    </aside>

    {{-- Peta --}}
    <div x-ref="bingkai" class="relative h-[68svh] min-h-80 shrink-0 scroll-mt-16 lg:h-auto lg:flex-1"><div x-ref="peta" class="absolute inset-0"></div></div>
</div>
@endsection
