@php
    $fmt = fn ($n) => number_format($n, 0, ',', '.');
    $ui = config('amikom.ui_klaster');
    $warna = config('amikom.warna_klaster');
    $pusat = $unggulan->first();
    $labelPeta = $unggulan->slice(0, 3)->values();
@endphp
<x-layouts.app title="Temukan Usaha Alumni" aktif="beranda">

{{-- HERO --}}
<section class="relative overflow-hidden">
    <div class="mx-auto max-w-5xl px-5 pb-16 pt-16 text-center sm:px-8 sm:pt-20">
        <span class="pill"><span class="size-1.5 rounded-full bg-brand"></span> Ekosistem Jejaring &amp; Direktori Bisnis AMIKOM Yogyakarta</span>
        <h1 class="mx-auto mt-7 max-w-4xl text-[2.5rem] font-extrabold leading-[1.08] tracking-tight sm:text-6xl">
            Temukan &amp; Dukung Ribuan Usaha Milik Alumni <span class="text-brand">AMIKOM.</span>
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-base leading-relaxed text-neutral-500 sm:text-lg">
            Jelajahi peta digital interaktif, perluas sinergi kemitraan B2B terpercaya, dan temukan inovasi terbaik karya almamater di seluruh Indonesia.
        </p>

        <form action="{{ route('peta') }}" method="GET" class="mx-auto mt-9 flex max-w-3xl flex-col gap-2 rounded-2xl border border-neutral-200 bg-white p-2 shadow-[0_12px_40px_-16px_rgb(88_28_135/0.25)] md:flex-row md:items-center md:rounded-full">
            <label class="flex flex-1 items-center gap-2.5 px-4 py-2">
                <x-icon name="search" class="size-[18px] shrink-0 text-neutral-400" />
                <span class="sr-only">Cari nama usaha</span>
                <input type="search" name="q" placeholder="Cari nama usaha…" class="w-full bg-transparent text-sm placeholder:text-neutral-400 focus:outline-none">
            </label>
            <label class="relative flex items-center gap-2 border-neutral-200 px-4 py-2 md:border-l">
                <x-icon name="layout-grid" class="size-4 shrink-0 text-neutral-500" />
                <span class="sr-only">Klaster</span>
                <select name="klaster" class="w-full appearance-none bg-transparent pr-6 text-sm font-medium focus:outline-none md:w-36">
                    <option value="">Semua Klaster</option>
                    @foreach ($klaster as $k)
                        <option value="{{ $k->slug }}">{{ $k->nama_kategori }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute right-3 size-4 text-neutral-400" />
            </label>
            <label class="relative flex items-center gap-2 border-neutral-200 px-4 py-2 md:border-l">
                <x-icon name="pin" class="size-4 shrink-0 text-emerald-600" />
                <span class="sr-only">Provinsi</span>
                <select name="provinsi" class="w-full appearance-none bg-transparent pr-6 text-sm font-medium focus:outline-none md:w-40">
                    <option value="">Semua Provinsi</option>
                    @foreach ($provinsi as $p)
                        <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute right-3 size-4 text-neutral-400" />
            </label>
            <button class="btn-primary rounded-full px-6"><x-icon name="pin" class="size-4" /> Cari di Peta</button>
        </form>

        <p class="mt-5 flex flex-wrap items-center justify-center gap-2 text-xs text-neutral-500">
            Pencarian populer:
            @foreach ([['SoftwareHouse', '#7C3AED'], ['KopiJogja', '#D97706'], ['AnimasiB2B', '#DB2777'], ['CreativeAgency', '#059669']] as [$tag, $c])
                <a href="{{ route('peta', ['q' => $tag]) }}" class="inline-flex items-center gap-1.5 rounded-full border border-neutral-200 bg-white px-3 py-1 font-medium text-neutral-600 hover:border-purple-300">
                    <span class="size-1.5 rounded-full" style="background: {{ $c }}"></span>#{{ $tag }}
                </a>
            @endforeach
        </p>
    </div>

    {{-- Pratinjau peta: visual statis, peta sebenarnya dibuat di halaman lain --}}
    <div class="mx-auto max-w-5xl px-5 pb-20 sm:px-8">
        <div class="relative h-[26rem] overflow-hidden rounded-3xl border border-neutral-200 bg-[#f6f3fb] shadow-[0_20px_60px_-30px_rgb(88_28_135/0.35)]" role="img" aria-label="Pratinjau peta usaha alumni di sekitar Kampus AMIKOM">
            <svg class="absolute inset-0 size-full" viewBox="0 0 800 420" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true">
                <path d="M-20 90 C 160 140, 260 40, 420 110 S 700 150, 830 80" stroke="#e4dcf2" stroke-width="14" stroke-linecap="round"/>
                <path d="M120 440 C 190 300, 330 280, 420 210 S 600 80, 650 -20" stroke="#e4dcf2" stroke-width="10" stroke-linecap="round"/>
                <path d="M-20 330 C 200 300, 360 380, 520 330 S 720 290, 830 340" stroke="#ece6f6" stroke-width="8" stroke-linecap="round"/>
                <path d="M520 -10 C 540 120, 600 200, 560 440" stroke="#ece6f6" stroke-width="6" stroke-linecap="round"/>
                <circle cx="400" cy="210" r="95" stroke="#a78bda" stroke-width="1.2" stroke-dasharray="4 6"/>
                <circle cx="400" cy="210" r="95" fill="#a78bda" fill-opacity=".08"/>
            </svg>

            <span class="absolute left-5 top-5 inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-semibold shadow-sm">
                <span class="size-2 rounded-full bg-emerald-500"></span> {{ $stat['usaha_label'] }} Usaha Aktif &amp; Terpetakan
                <span class="rounded bg-purple-100 px-1.5 py-0.5 text-[10px] font-bold text-brand">GPS Realtime</span>
            </span>

            <div class="absolute left-1/2 top-[50%] -translate-x-1/2 -translate-y-1/2 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-brand text-white shadow-lg shadow-purple-900/30"><x-icon name="graduation" class="size-6" /></span>
                <span class="mt-2 inline-block rounded-full bg-neutral-900 px-3 py-1 text-[11px] font-semibold text-white">Kampus AMIKOM (Pusat)</span>
            </div>

            @if ($labelPeta->get(0))
                <div class="absolute left-[24%] top-[20%] flex flex-col items-start gap-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold shadow-sm"><span class="size-1.5 rounded-full bg-brand"></span>{{ \Illuminate\Support\Str::words($labelPeta[0]->nama_usaha, 2, '') }} • {{ number_format($labelPeta[0]->jarakDariKampus(), 1, ',', '.') }} km</span>
                    <span class="ml-10 grid size-9 place-items-center rounded-full bg-white text-brand shadow"><x-icon name="terminal" class="size-4" /></span>
                </div>
            @endif
            <span class="absolute right-[14%] top-[25%] grid size-9 place-items-center rounded-full bg-white text-pink-600 shadow"><x-icon name="film" class="size-4" /></span>
            @if ($labelPeta->get(1))
                <div class="absolute bottom-[22%] right-[16%] flex flex-col items-end gap-1">
                    <span class="grid size-9 place-items-center rounded-full bg-white text-amber-600 shadow"><x-icon name="coffee" class="size-4" /></span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold shadow-sm"><span class="size-1.5 rounded-full bg-amber-500"></span>{{ \Illuminate\Support\Str::words($labelPeta[1]->nama_usaha, 3, '') }}</span>
                </div>
            @endif

            @if ($pusat)
                <div class="absolute bottom-4 left-4 flex w-[19rem] max-w-[calc(100%-2rem)] items-center gap-3 rounded-2xl bg-white p-3 shadow-xl">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-purple-100 text-brand"><x-icon name="terminal" class="size-5" /></span>
                    <div class="min-w-0 flex-1 text-left">
                        <p class="flex items-center gap-1 truncate text-[13px] font-bold">{{ $pusat->nama_usaha }} <x-icon name="check-circle" class="size-3.5 shrink-0 text-emerald-600" /></p>
                        <p class="truncate text-[11px] text-neutral-500">{{ $pusat->kecamatan }}, {{ $pusat->kota_kabupaten }}</p>
                        <p class="text-[11px] font-semibold text-amber-600">★ {{ number_format($pusat->reviews_avg_rating ?? 0, 1, ',', '.') }} <span class="font-normal text-neutral-400">({{ $pusat->reviews_count }} ulasan) • {{ number_format($pusat->jarakDariKampus(), 1, ',', '.') }} km dari kampus</span></p>
                    </div>
                    <a href="{{ $pusat->getDirectionsLink() }}" target="_blank" rel="noopener" class="shrink-0 rounded-lg bg-brand px-3 py-2 text-xs font-bold text-white">Rute</a>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- STATISTIK --}}
<section class="bg-white/70">
    <div class="mx-auto grid max-w-7xl gap-4 px-5 py-14 sm:grid-cols-2 sm:px-8 lg:grid-cols-4">
        @php
            $kartuStat = [
                ['shield-check', '#581C87', $stat['usaha_label'], '', 'Usaha Terverifikasi', 'Divalidasi langsung berdasarkan database kelulusan almamater AMIKOM.'],
                ['globe', '#2563EB', $stat['provinsi'], 'Provinsi', 'Jangkauan Global', 'Jejaring usaha alumni membentang dari Sabang hingga 8 mancanegara.'],
                ['banknote', '#059669', 'Rp'.$stat['nilai_sinergi'], 'M', 'Nilai Sinergi B2B', 'Perputaran kontrak dan kolaborasi bisnis antar sesama rekan alumni.'],
                ['thumbs-up', '#D97706', $stat['kepuasan'], '%', 'Kepuasan Klien', 'Tingkat kepuasan mitra terhadap kualitas layanan dan deliverables produk.'],
            ];
        @endphp
        @foreach ($kartuStat as [$ikon, $c, $angka, $satuan, $judul, $isi])
            <div class="card p-5" style="--c: {{ $c }}">
                <span class="klaster-ikon grid size-9 place-items-center rounded-lg"><x-icon :name="$ikon" class="size-[18px]" /></span>
                <p class="mt-4 text-3xl font-extrabold tracking-tight">{{ $angka }}<span class="ml-1 text-base font-bold klaster-teks">{{ $satuan }}</span></p>
                <p class="mt-1 text-sm font-bold">{{ $judul }}</p>
                <p class="mt-1 text-xs leading-relaxed text-neutral-500">{{ $isi }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- KLASTER INDUSTRI --}}
<section class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <span class="pill"><x-icon name="layout-grid" class="size-3.5 text-brand" /> Katalog Ekosistem</span>
            <h2 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Jelajahi Berdasarkan Klaster Industri</h2>
        </div>
        <a href="{{ route('peta') }}" class="inline-flex items-center gap-2 rounded-full border border-purple-200 bg-purple-50 px-4 py-2 text-sm font-semibold text-brand hover:bg-purple-100">
            Lihat Seluruh Direktori ({{ $stat['usaha_label'] }}) <x-icon name="arrow-right" class="size-4" />
        </a>
    </div>

    <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($klaster as $k)
            <a href="{{ route('peta', ['klaster' => $k->slug]) }}" class="card klaster-sudut group relative block overflow-hidden p-6 transition hover:-translate-y-0.5" style="--c: {{ $warna[$k->slug] ?? '#581C87' }}">
                <div class="flex items-start justify-between">
                    <span class="klaster-ikon grid size-10 place-items-center rounded-xl"><x-icon :name="$ui[$k->slug]['ikon'] ?? 'store'" class="size-5" /></span>
                    <span class="rounded-full bg-white/80 px-2.5 py-1 text-[11px] font-bold klaster-teks">{{ $fmt($k->usaha_count) }} Usaha</span>
                </div>
                <h3 class="mt-5 text-lg font-extrabold">{{ $k->nama_kategori }}</h3>
                <p class="mt-2 min-h-[3.75rem] text-sm leading-relaxed text-neutral-500">{{ $k->deskripsi }}</p>
                <span class="mt-5 flex items-center justify-between text-sm font-semibold klaster-teks">
                    {{ $ui[$k->slug]['cta'] ?? 'Jelajahi' }}
                    <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" />
                </span>
            </a>
        @endforeach
    </div>
</section>

{{-- KAPABILITAS --}}
<section class="bg-white/70">
    <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
        <div class="text-center">
            <p class="text-xs font-bold tracking-wider text-brand">KAPABILITAS PLATFORM</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">Dirancang untuk Kolaborasi Tanpa Sekat</h2>
            <p class="mx-auto mt-3 max-w-xl text-neutral-500">Ekosistem terintegrasi yang menghubungkan database alumni dengan dunia industri riil.</p>
        </div>
        <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['pin', 'Peta Presisi Digital', 'Akses koordinat akurat cabang usaha alumni dilengkapi petunjuk arah langsung.'],
                ['shield-check', 'Validasi Resmi Kampus', 'Setiap profil diverifikasi langsung melalui database NIM alumnus resmi AMIKOM.'],
                ['network', 'Forum B2B Terpadu', 'Peluang pengadaan tender, penyediaan bahan baku, dan subkontrak proyek mutual.'],
                ['cart', 'Katalog & Transaksi', 'Beli produk langsung atau pesan jasa secara transparan melalui etalase alumni.'],
            ] as [$ikon, $judul, $isi])
                <div class="card p-6">
                    <span class="grid size-10 place-items-center rounded-xl border border-neutral-200 text-brand"><x-icon :name="$ikon" class="size-5" /></span>
                    <h3 class="mt-5 font-extrabold">{{ $judul }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-500">{{ $isi }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- USAHA UNGGULAN --}}
<section class="mx-auto max-w-7xl px-5 py-20 sm:px-8" x-data>
    <div class="flex items-end justify-between gap-4">
        <div>
            <span class="pill"><x-icon name="users" class="size-3.5 text-brand" /> Sorotan Komunitas</span>
            <h2 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Usaha Alumni Unggulan</h2>
        </div>
        <div class="hidden gap-2 sm:flex">
            <button type="button" @click="$refs.rel.scrollBy({ left: -320, behavior: 'smooth' })" class="grid size-10 place-items-center rounded-full border border-neutral-200 bg-white hover:border-purple-300" aria-label="Sebelumnya"><x-icon name="chevron-left" class="size-4" /></button>
            <button type="button" @click="$refs.rel.scrollBy({ left: 320, behavior: 'smooth' })" class="grid size-10 place-items-center rounded-full border border-neutral-200 bg-white hover:border-purple-300" aria-label="Berikutnya"><x-icon name="chevron-right" class="size-4" /></button>
        </div>
    </div>

    @if ($unggulan->isEmpty())
        <p class="mt-10 rounded-2xl border border-dashed border-neutral-300 p-10 text-center text-sm text-neutral-500">Belum ada usaha terverifikasi. Jalankan <code>php artisan db:seed</code> untuk data demo.</p>
    @else
        <div x-ref="rel" class="-mx-5 mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto px-5 pb-4 sm:-mx-8 sm:px-8 [scrollbar-width:none]">
            @foreach ($unggulan as $b)
                @php $c = $warna[$b->category->slug ?? ''] ?? '#581C87'; @endphp
                <article class="card w-[17.5rem] shrink-0 snap-start overflow-hidden sm:w-[19rem] xl:w-[calc(25%-0.95rem)]" style="--c: {{ $c }}">
                    <div class="relative h-40">
                        @if ($b->coverUrl())
                            <img src="{{ $b->coverUrl() }}" alt="Foto {{ $b->nama_usaha }}" class="size-full object-cover" loading="lazy">
                        @else
                            <div class="klaster-ikon grid size-full place-items-center" aria-hidden="true">
                                <x-icon :name="$ui[$b->category->slug ?? '']['ikon'] ?? 'store'" class="size-12 opacity-60" />
                            </div>
                        @endif
                        <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-bold text-emerald-700 shadow-sm"><x-icon name="check-circle" class="size-3" /> DAK AMIKOM Verified</span>
                        <span class="absolute bottom-3 right-3 inline-flex items-center gap-1 rounded-full bg-neutral-900/80 px-2.5 py-1 text-[11px] font-bold text-white">
                            <x-icon name="star" class="size-3 text-amber-400" />
                            @if ($b->reviews_count)
                                {{ number_format($b->reviews_avg_rating, 1, ',', '.') }} ({{ $b->reviews_count }})
                            @else
                                Baru
                            @endif
                        </span>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center justify-between gap-2 text-[11px] font-bold">
                            <span class="klaster-teks truncate">{{ $b->category->nama_kategori }}</span>
                            @if ($b->alumniProfile)
                                <span class="shrink-0 rounded bg-neutral-100 px-1.5 py-0.5 text-neutral-600">{{ $b->alumniProfile->badge }}</span>
                            @endif
                        </div>
                        <h3 class="mt-2 text-lg font-extrabold leading-snug">{{ $b->nama_usaha }}</h3>
                        <p class="mt-0.5 text-xs text-neutral-500">{{ $b->alumniProfile?->nama_lengkap }}</p>
                        <p class="mt-3 flex items-center gap-1.5 text-xs text-neutral-500">
                            <x-icon name="pin" class="size-3.5 klaster-teks" />
                            {{ $b->kecamatan }}, {{ $b->kota_kabupaten }} ({{ number_format($b->jarakDariKampus(), 1, ',', '.') }} km)
                        </p>
                        <div class="mt-3 flex min-h-[1.75rem] flex-wrap gap-1.5">
                            @foreach (array_slice($b->tags ?? [], 0, 2) as $tag)
                                <span class="chip">{{ $tag }}</span>
                            @endforeach
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-2">
                            <a href="{{ route('usaha.show', $b->id) }}" class="rounded-lg border border-neutral-200 px-3 py-2 text-center text-xs font-bold hover:bg-neutral-50">Profil Lengkap</a>
                            <a href="{{ $b->getDirectionsLink() }}" target="_blank" rel="noopener" class="klaster-tombol inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-bold hover:opacity-90"><x-icon name="navigation" class="size-3.5" /> Rute</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

{{-- TESTIMONI --}}
<section class="bg-white/70">
    <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
        <div class="text-center">
            <p class="text-xs font-bold tracking-wider text-brand">KISAH SUKSES</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">Dampak Nyata Kolaborasi Alumni</h2>
        </div>
        <div class="mt-12 grid gap-5 md:grid-cols-3">
            @foreach ($testimoni as $t)
                <figure class="card flex flex-col justify-between p-7">
                    <blockquote class="text-sm leading-relaxed text-neutral-700">“{{ $t['isi'] }}”</blockquote>
                    <figcaption class="mt-7 flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-full bg-purple-100 text-xs font-extrabold text-brand">{{ $t['inisial'] }}</span>
                        <span>
                            <span class="block text-sm font-bold">{{ $t['nama'] }}</span>
                            <span class="block text-xs text-neutral-500">{{ $t['peran'] }}</span>
                        </span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand via-purple-900 to-brand-dark p-8 text-white sm:p-14">
        <div class="pointer-events-none absolute -right-20 -top-24 size-96 rounded-full bg-purple-400/20 blur-3xl"></div>
        <div class="relative max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-xs font-medium"><span class="size-1.5 rounded-full bg-emerald-400"></span> Registrasi Usaha Terbuka • Bebas Biaya Pendaftaran</span>
            <h2 class="mt-6 text-3xl font-extrabold leading-tight tracking-tight sm:text-5xl">Punya Usaha Sendiri? Daftarkan Profil Bisnis Anda Sekarang.</h2>
            <p class="mt-5 leading-relaxed text-purple-100">Dapatkan eksposur prioritas ke puluhan ribu jejaring alumni, calon klien korporat, dan partner strategis dengan lencana resmi terverifikasi almamater AMIKOM.</p>
            <ul class="mt-6 flex flex-wrap gap-x-7 gap-y-2 text-sm text-purple-100">
                @foreach (['Gratis seumur hidup', 'Verifikasi DAK resmi', 'Akses Forum Tender B2B'] as $poin)
                    <li class="flex items-center gap-2"><x-icon name="check-circle" class="size-4 text-emerald-400" /> {{ $poin }}</li>
                @endforeach
            </ul>
            <div class="mt-9 flex flex-wrap gap-3">
                <a href="{{ route('register.alumni') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-brand hover:bg-purple-50"><x-icon name="store" class="size-4" /> Daftarkan Usaha Saya Sekarang</a>
                <a href="{{ route('bantuan') }}" class="btn-light px-6 py-3.5"><x-icon name="info" class="size-4" /> Pelajari Persyaratan &amp; Dokumen</a>
            </div>
        </div>
    </div>
</section>

</x-layouts.app>
