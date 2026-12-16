@extends('layouts.app')

@section('title', 'Beranda')

@php
    $sorot = $unggulan->firstWhere('is_featured', true) ?? $unggulan->first();
@endphp

@section('content')
    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute -left-40 -top-40 size-[560px] rounded-full bg-purple-200/50 blur-3xl"></div>
            <div class="absolute -right-40 top-40 size-[480px] rounded-full bg-emerald-100/60 blur-3xl"></div>
            <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-b from-transparent to-white"></div>
        </div>

        <div class="mx-auto max-w-7xl px-4 pb-20 pt-14 sm:px-6 lg:px-8 lg:pt-20">
            <div class="mx-auto max-w-4xl text-center">
                <span class="inline-flex items-center gap-2 rounded-full border border-purple-200 bg-white/80 px-4 py-1.5 text-xs font-semibold text-purple-900 shadow-sm">
                    <span class="size-1.5 rounded-full bg-purple-700"></span>
                    Ekosistem Jejaring &amp; Direktori Bisnis AMIKOM Yogyakarta
                    <x-icon name="badge-check" class="size-3.5" />
                </span>

                <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                    Temukan &amp; Dukung Ribuan Usaha Milik Alumni <span class="text-purple-800">AMIKOM</span>.
                </h1>
                <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-slate-500 sm:text-lg">
                    Jelajahi peta digital interaktif, perluas sinergi kemitraan B2B terpercaya, dan temukan inovasi terbaik karya almamater di seluruh Indonesia.
                </p>

                {{-- Pencarian --}}
                <form action="{{ route('peta') }}" method="GET"
                      class="mx-auto mt-9 flex max-w-3xl flex-col gap-2 rounded-3xl border border-slate-200 bg-white p-2 shadow-xl shadow-purple-900/5 md:flex-row md:items-center md:rounded-full">
                    <label class="relative flex flex-1 items-center">
                        <span class="sr-only">Cari nama usaha</span>
                        <x-icon name="search" class="pointer-events-none absolute left-4 size-4 text-slate-400" />
                        <input type="search" name="q" placeholder="Cari nama usaha atau layanan…"
                               class="w-full rounded-full border-0 bg-transparent py-3 pl-11 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                    </label>
                    <span class="hidden h-6 w-px bg-slate-200 md:block"></span>
                    <label class="relative flex items-center md:w-44">
                        <span class="sr-only">Klaster</span>
                        <x-icon name="layers" class="pointer-events-none absolute left-4 size-4 text-slate-400" />
                        <select name="klaster" class="w-full appearance-none rounded-full border-0 bg-transparent py-3 pl-10 pr-8 text-sm font-medium text-slate-700 focus:outline-none focus:ring-0">
                            <option value="">Semua Klaster</option>
                            @foreach ($kategori as $k)
                                <option value="{{ $k->slug }}">{{ $k->nama_kategori }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute right-3 size-4 text-slate-400" />
                    </label>
                    <span class="hidden h-6 w-px bg-slate-200 md:block"></span>
                    <label class="relative flex items-center md:w-44">
                        <span class="sr-only">Provinsi</span>
                        <x-icon name="map-pin" class="pointer-events-none absolute left-4 size-4 text-emerald-600" />
                        <select name="provinsi" class="w-full appearance-none rounded-full border-0 bg-transparent py-3 pl-10 pr-8 text-sm font-medium text-slate-700 focus:outline-none focus:ring-0">
                            <option value="">Semua Provinsi</option>
                            @foreach ($provinsi as $p)
                                <option value="{{ $p }}" @selected($p === 'DI Yogyakarta')>{{ $p }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute right-3 size-4 text-slate-400" />
                    </label>
                    <button class="inline-flex items-center justify-center gap-2 rounded-full bg-purple-900 px-6 py-3 text-sm font-semibold text-white shadow-md shadow-purple-900/25 transition hover:bg-purple-800">
                        <x-icon name="map-pin" class="size-4" /> Cari di Peta
                    </button>
                </form>

                <div class="mt-5 flex flex-wrap items-center justify-center gap-2 text-xs">
                    <span class="text-slate-400">Pencarian populer:</span>
                    @foreach (config('amikom.tag_populer') as [$tag, $warna])
                        <a href="{{ route('peta', ['q' => ltrim($tag, '#')]) }}"
                           class="inline-flex items-center gap-1.5 rounded-full border bg-white px-3 py-1 font-medium transition hover:shadow-sm"
                           style="color: {{ $warna }}; border-color: {{ $warna }}33">
                            <span class="size-1.5 rounded-full" style="background: {{ $warna }}"></span>{{ $tag }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Preview peta (visual saja) --}}
            <div class="relative mx-auto mt-14 max-w-4xl">
                <div class="map-grid relative h-[340px] overflow-hidden rounded-[28px] border border-slate-200 shadow-2xl shadow-purple-900/10 sm:h-[400px]">
                    <svg class="absolute inset-0 size-full" viewBox="0 0 800 400" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M-20 120 C 180 60, 320 220, 520 150 S 760 80, 840 130" fill="none" stroke="#e9d5ff" stroke-width="10" stroke-linecap="round" />
                        <path d="M-20 300 C 160 240, 300 330, 480 260 S 700 230, 840 290" fill="none" stroke="#ede9fe" stroke-width="7" stroke-linecap="round" />
                        <path d="M380 -20 C 360 120, 430 240, 400 420" fill="none" stroke="#f3e8ff" stroke-width="7" stroke-linecap="round" />
                    </svg>

                    <span class="absolute left-5 top-5 inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm">
                        <span class="size-2 rounded-full bg-emerald-500"></span>
                        {{ \App\Support\Statistik::format($stat['usaha']) }} Usaha Aktif &amp; Terpetakan
                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">GPS Realtime</span>
                    </span>

                    {{-- Kampus --}}
                    <div class="absolute left-1/2 top-[45%] -translate-x-1/2 -translate-y-1/2">
                        <div class="absolute left-1/2 top-1/2 size-48 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-dashed border-purple-300/70"></div>
                        <div class="absolute left-1/2 top-1/2 size-24 -translate-x-1/2 -translate-y-1/2 rounded-full bg-purple-200/40"></div>
                        <div class="relative grid size-12 place-items-center rounded-full bg-purple-900 text-white shadow-lg ring-4 ring-white">
                            <x-icon name="graduation-cap" class="size-5" />
                        </div>
                        <span class="absolute left-1/2 top-full mt-2 -translate-x-1/2 whitespace-nowrap rounded-full bg-slate-900 px-2.5 py-1 text-[10px] font-semibold text-white">
                            ✦ Kampus AMIKOM (Pusat)
                        </span>
                    </div>

                    {{-- Pin usaha --}}
                    @foreach ($pin as $p)
                        @php $warna = $p['usaha']->category->warna(); @endphp
                        <div class="group absolute -translate-x-1/2 -translate-y-1/2" style="left: {{ $p['x'] }}%; top: {{ $p['y'] }}%">
                            <span class="grid size-9 place-items-center rounded-xl border-2 bg-white shadow-md transition group-hover:scale-110"
                                  style="border-color: {{ $warna }}; color: {{ $warna }}">
                                <x-icon :name="config('amikom.ikon_klaster.'.$p['usaha']->category->slug, 'store')" class="size-4" />
                            </span>
                            <span class="absolute left-1/2 top-full mt-1.5 hidden -translate-x-1/2 items-center gap-1 whitespace-nowrap rounded-full bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-700 shadow sm:inline-flex">
                                <span class="size-1.5 rounded-full" style="background: {{ $warna }}"></span>
                                {{ $p['usaha']->nama_usaha }} • {{ number_format($p['usaha']->jarakDariKampus(), 1, ',', '.') }} km
                            </span>
                        </div>
                    @endforeach

                    {{-- Kartu usaha melayang --}}
                    @if ($sorot)
                        <div class="absolute bottom-5 left-5 right-5 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white/95 p-3 shadow-xl backdrop-blur sm:right-auto sm:w-[360px]">
                            @if ($sorot->coverUrl())
                                <img src="{{ $sorot->coverUrl() }}" alt="" class="size-12 shrink-0 rounded-xl object-cover">
                            @else
                                <span class="grid size-12 shrink-0 place-items-center rounded-xl text-white" style="background: {{ $sorot->category->warna() }}">
                                    <x-icon :name="config('amikom.ikon_klaster.'.$sorot->category->slug, 'store')" class="size-5" />
                                </span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="flex items-center gap-1 truncate text-sm font-bold text-slate-900">
                                    {{ $sorot->nama_usaha }} <x-icon name="badge-check" class="size-4 shrink-0 text-emerald-600" />
                                </p>
                                <p class="truncate text-[11px] text-slate-500">
                                    {{ $sorot->alumniProfile->nama_lengkap }} ({{ $sorot->alumniProfile->badge }}) • {{ $sorot->kecamatan }}
                                </p>
                                <p class="mt-0.5 flex items-center gap-1 text-[11px]">
                                    <x-icon name="star" class="size-3 fill-amber-400 text-amber-400" />
                                    <span class="font-semibold text-amber-600">{{ number_format($sorot->reviews_avg_rating ?? 0, 1) }} ({{ $sorot->reviews_count }} ulasan)</span>
                                    <span class="text-slate-400">• {{ number_format($sorot->jarakDariKampus(), 1, ',', '.') }} km dari kampus</span>
                                </p>
                            </div>
                            <a href="{{ $sorot->getDirectionsLink() }}" target="_blank" rel="noopener"
                               class="inline-flex shrink-0 items-center gap-1 rounded-full bg-purple-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-purple-800">
                                <x-icon name="navigation" class="size-3" /> Rute
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ============ STATISTIK ============ --}}
    @php
        $statKartu = [
            ['shield-check', '#7C3AED', \App\Support\Statistik::format($stat['usaha']), '', 'Usaha Terverifikasi', 'Divalidasi langsung berdasarkan database kelulusan almamater AMIKOM.'],
            ['globe', '#2563EB', $stat['provinsi'], 'Provinsi', 'Jangkauan Global', 'Jejaring usaha alumni membentang dari Sabang hingga mancanegara.'],
            ['banknote', '#059669', 'Rp '.config('amikom.statistik.nilai_sinergi'), 'M', 'Nilai Sinergi B2B', 'Perputaran kontrak dan kolaborasi bisnis antar sesama rekan alumni.'],
            ['thumbs-up', '#D97706', config('amikom.statistik.kepuasan'), '%', 'Kepuasan Klien', 'Tingkat kepuasan mitra terhadap kualitas layanan dan deliverables produk.'],
        ];
    @endphp
    <section class="border-y border-slate-100 bg-white py-14">
        <div class="mx-auto grid max-w-7xl gap-4 px-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            @foreach ($statKartu as [$ikon, $warna, $angka, $satuan, $judul, $desk])
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:shadow-md">
                    <div class="flex items-center gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl" style="background: {{ $warna }}14; color: {{ $warna }}">
                            <x-icon :name="$ikon" class="size-5" />
                        </span>
                        <p class="text-3xl font-extrabold tracking-tight text-slate-900">
                            {{ $angka }}<span class="ml-0.5 text-base font-bold" style="color: {{ $warna }}">{{ $satuan }}</span>
                        </p>
                    </div>
                    <p class="mt-4 text-sm font-bold text-slate-900">{{ $judul }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $desk }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ KATALOG KLASTER ============ --}}
    <section id="katalog" class="bg-slate-50/70 py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-purple-900">
                        <x-icon name="grid" class="size-3.5" /> Katalog Ekosistem
                    </span>
                    <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Jelajahi Berdasarkan Klaster Industri</h2>
                </div>
                <a href="{{ route('direktori') }}" class="inline-flex items-center gap-1.5 rounded-full border border-purple-200 bg-white px-4 py-2 text-sm font-semibold text-purple-900 hover:bg-purple-50">
                    Lihat Seluruh Direktori ({{ \App\Support\Statistik::format($stat['usaha']) }}) <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($kategori as $k)
                    @php $warna = $k->warna(); @endphp
                    <a href="{{ route('peta', ['klaster' => $k->slug]) }}"
                       class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                        <div class="pointer-events-none absolute -right-10 -top-10 size-36 rounded-full" style="background: {{ $warna }}10"></div>
                        <div class="relative flex items-start justify-between">
                            <span class="grid size-11 place-items-center rounded-xl" style="background: {{ $warna }}18; color: {{ $warna }}">
                                <x-icon :name="config('amikom.ikon_klaster.'.$k->slug, 'store')" class="size-5" />
                            </span>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" style="background: {{ $warna }}14; color: {{ $warna }}">
                                {{ number_format($k->usaha_count, 0, ',', '.') }} Usaha
                            </span>
                        </div>
                        <h3 class="relative mt-5 text-lg font-bold text-slate-900">{{ $k->nama_kategori }}</h3>
                        <p class="relative mt-2 min-h-10 text-sm leading-relaxed text-slate-500">{{ $k->deskripsi }}</p>
                        <div class="relative mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-sm font-semibold" style="color: {{ $warna }}">
                            Jelajahi {{ \Illuminate\Support\Str::lower($k->nama_kategori) }}
                            <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ KAPABILITAS ============ --}}
    @php
        $fitur = [
            ['crosshair', '#7C3AED', 'Peta Presisi Digital', 'Akses koordinat akurat cabang usaha alumni dilengkapi petunjuk arah langsung.'],
            ['circle-check', '#059669', 'Validasi Resmi Kampus', 'Setiap profil diverifikasi langsung melalui database NIM alumni resmi AMIKOM.'],
            ['network', '#DB2777', 'Forum B2B Terpadu', 'Peluang pengadaan tender, penyediaan bahan baku, dan subkontrak proyek mutual.'],
            ['cart', '#D97706', 'Katalog & Transaksi', 'Beli produk langsung atau pesan jasa secara transparan melalui etalase alumni.'],
        ];
    @endphp
    <section class="py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="text-[11px] font-bold uppercase tracking-wider text-purple-800">Kapabilitas Platform</span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Dirancang untuk Kolaborasi Tanpa Sekat</h2>
                <p class="mt-3 text-slate-500">Ekosistem terintegrasi yang menghubungkan database alumni dengan dunia industri riil.</p>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($fitur as [$ikon, $warna, $judul, $desk])
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-6">
                        <span class="grid size-10 place-items-center rounded-full bg-white shadow-sm" style="color: {{ $warna }}">
                            <x-icon :name="$ikon" class="size-5" />
                        </span>
                        <h3 class="mt-5 font-bold text-slate-900">{{ $judul }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $desk }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ USAHA UNGGULAN ============ --}}
    <section x-data="carousel" class="bg-slate-50/70 py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-purple-900">
                        <x-icon name="award" class="size-3.5" /> Sorotan Komunitas
                    </span>
                    <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Usaha Alumni Unggulan</h2>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="geser(-1)" class="grid size-10 place-items-center rounded-full border border-slate-200 bg-white text-slate-600 hover:bg-slate-100" aria-label="Sebelumnya">
                        <x-icon name="chevron-left" class="size-4" />
                    </button>
                    <button type="button" @click="geser(1)" class="grid size-10 place-items-center rounded-full border border-slate-200 bg-white text-slate-600 hover:bg-slate-100" aria-label="Berikutnya">
                        <x-icon name="chevron-right" class="size-4" />
                    </button>
                </div>
            </div>

            @if ($unggulan->isEmpty())
                <p class="mt-10 rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">
                    Belum ada usaha terverifikasi. Jalankan <code class="rounded bg-slate-100 px-1.5">php artisan db:seed</code> untuk data demo.
                </p>
            @else
                <div x-ref="track" class="no-scrollbar -mx-4 mt-10 flex snap-x snap-mandatory gap-6 overflow-x-auto px-4 pb-4">
                    @foreach ($unggulan as $b)
                        @php $warna = $b->category->warna(); @endphp
                        <article class="w-[280px] shrink-0 snap-start overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-lg sm:w-[292px]">
                            <div class="relative h-40">
                                @if ($b->coverUrl())
                                    <img src="{{ $b->coverUrl() }}" alt="Foto {{ $b->nama_usaha }}" class="size-full object-cover" loading="lazy">
                                @else
                                    <div class="grid size-full place-items-center" style="background: linear-gradient(135deg, {{ $warna }}, {{ $warna }}99)">
                                        <x-icon :name="config('amikom.ikon_klaster.'.$b->category->slug, 'store')" class="size-12 text-white/80" />
                                    </div>
                                @endif
                                <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-bold text-emerald-700 shadow-sm">
                                    <x-icon name="badge-check" class="size-3" /> DAK AMIKOM Verified
                                </span>
                                <span class="absolute bottom-3 right-3 inline-flex items-center gap-1 rounded-full bg-slate-900/80 px-2 py-1 text-[10px] font-semibold text-white">
                                    <x-icon name="star" class="size-3 fill-amber-400 text-amber-400" />
                                    {{ number_format($b->reviews_avg_rating ?? 0, 1) }} ({{ $b->reviews_count }})
                                </span>
                            </div>
                            <div class="p-5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate text-[10px] font-bold uppercase tracking-wider" style="color: {{ $warna }}">{{ $b->category->nama_kategori }}</span>
                                    <span class="shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-bold" style="background: {{ $warna }}14; color: {{ $warna }}">{{ $b->alumniProfile->badge }}</span>
                                </div>
                                <h3 class="mt-2 truncate text-base font-bold text-slate-900">{{ $b->nama_usaha }}</h3>
                                <p class="truncate text-xs text-slate-500">{{ $b->alumniProfile->nama_lengkap }}</p>
                                <p class="mt-2 flex items-center gap-1 text-xs text-slate-500">
                                    <x-icon name="map-pin" class="size-3.5 shrink-0" />
                                    <span class="truncate">{{ $b->kecamatan }}, {{ $b->kota_kabupaten }} ({{ number_format($b->jarakDariKampus(), 1, ',', '.') }} km)</span>
                                </p>
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach (array_slice($b->tags ?? [], 0, 2) as $tag)
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">{{ $tag }}</span>
                                    @endforeach
                                </div>
                                <div class="mt-5 grid grid-cols-2 gap-2">
                                    <a href="{{ $b->url() }}" class="rounded-full border border-slate-200 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50">Profil Lengkap</a>
                                    <a href="{{ $b->getDirectionsLink() }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center justify-center gap-1 rounded-full py-2 text-xs font-semibold text-white hover:opacity-90" style="background: {{ $warna }}">
                                        <x-icon name="navigation" class="size-3" /> Rute
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ============ TESTIMONI ============ --}}
    <section class="py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <span class="text-[11px] font-bold uppercase tracking-wider text-purple-800">Kisah Sukses</span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Dampak Nyata Kolaborasi Alumni</h2>
            </div>
            <div class="mt-12 grid gap-5 md:grid-cols-3">
                @foreach (config('amikom.testimoni') as $i => $t)
                    @php $warna = ['#7C3AED', '#059669', '#2563EB'][$i % 3]; @endphp
                    <figure class="flex flex-col rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
                        <blockquote class="flex-1 text-[15px] leading-relaxed text-slate-600">“{{ $t['isi'] }}”</blockquote>
                        <figcaption class="mt-6 flex items-center gap-3">
                            <span class="grid size-10 place-items-center rounded-full text-xs font-bold" style="background: {{ $warna }}18; color: {{ $warna }}">{{ $t['inisial'] }}</span>
                            <span>
                                <span class="block text-sm font-bold text-slate-900">{{ $t['nama'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $t['peran'] }}</span>
                            </span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ CTA ============ --}}
    <section class="pb-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-[32px] bg-gradient-to-br from-purple-950 via-purple-900 to-purple-700 px-6 py-14 text-white shadow-2xl shadow-purple-900/30 sm:px-14">
                <div class="pointer-events-none absolute -right-20 -top-20 size-80 rounded-full bg-purple-500/30 blur-3xl"></div>
                <div class="pointer-events-none absolute bottom-0 right-1/3 size-60 rounded-full bg-fuchsia-500/20 blur-3xl"></div>

                <div class="relative max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/20">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span> Registrasi Usaha Terbuka • Bebas Biaya Pendaftaran
                    </span>
                    <h2 class="mt-5 text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl">Punya Usaha Sendiri? Daftarkan Profil Bisnis Anda Sekarang.</h2>
                    <p class="mt-4 leading-relaxed text-purple-100">
                        Dapatkan eksposur prioritas ke puluhan ribu jejaring alumni, calon klien korporat, dan partner strategis dengan lencana resmi terverifikasi almamater AMIKOM.
                    </p>
                    <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-purple-100">
                        @foreach (['Gratis seumur hidup', 'Verifikasi DAK resmi', 'Akses Forum Tender B2B'] as $poin)
                            <li class="flex items-center gap-1.5"><x-icon name="circle-check" class="size-4 text-emerald-400" /> {{ $poin }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ auth()->check() ? route('usaha.create') : route('register.alumni') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-purple-900 shadow-lg transition hover:bg-purple-50">
                            <x-icon name="store" class="size-4" /> Daftarkan Usaha Saya Sekarang
                        </a>
                        <a href="#" class="inline-flex items-center justify-center gap-2 rounded-full px-6 py-3 text-sm font-semibold text-white ring-1 ring-white/30 transition hover:bg-white/10">
                            <x-icon name="info" class="size-4" /> Pelajari Persyaratan &amp; Dokumen
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
