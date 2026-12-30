@extends('layouts.app')
@section('title', $usaha->nama_usaha)
@section('content')
@php
    $warna = $usaha->category?->warna() ?? '#581C87';
    $buka = $usaha->statusBuka();
    $jadwal = $usaha->jadwal_operasional ? \App\Models\Business::kelompokJadwal($usaha->jadwal_operasional) : [];
    $galeri = $usaha->galeriUrls();
    $waLink = $usaha->whatsappLink();
    $bisaDibuka = $usaha->bisaMenerimaPesanan(); // produk di daftar ini semuanya aktif
@endphp
@includeWhen(session('konfirmasi_ganti'), 'keranjang.konfirmasi-ganti', ['k' => session('konfirmasi_ganti')])
<div x-data="interaksi('{{ route('usaha.interaksi', $usaha) }}')">
    @if ($usaha->status_verifikasi !== 'approved')
        <div class="bg-amber-50 px-4 py-2.5 text-center text-sm font-semibold text-amber-800">Pratinjau — usaha ini berstatus <x-ui.status :status="$usaha->status_verifikasi" /> dan belum tampil di publik.</div>
    @endif

    {{-- Sampul --}}
    <div class="relative h-56 sm:h-72">
        @if ($usaha->coverUrl())<img src="{{ $usaha->coverUrl() }}" alt="Sampul {{ $usaha->nama_usaha }}" class="size-full object-cover">
        @else<div class="size-full" style="background: linear-gradient(135deg, {{ $warna }}, {{ $warna }}88)"></div>@endif
        <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 to-transparent"></div>
    </div>

    <div class="mx-auto -mt-16 max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="relative rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start gap-4">
                <div class="-mt-14 size-24 shrink-0 overflow-hidden rounded-2xl border-4 border-white shadow-md" style="background: {{ $warna }}">
                    @if ($usaha->logoUrl())<img src="{{ $usaha->logoUrl() }}" alt="Logo" class="size-full object-cover">
                    @else<span class="grid size-full place-items-center text-2xl font-extrabold text-white">{{ $usaha->inisial() }}</span>@endif
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $usaha->nama_usaha }}</h1>
                        @if ($usaha->status_verifikasi === 'approved')<span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700"><x-icon name="badge-check" class="size-3.5" /> Terverifikasi DAK</span>@endif
                    </div>
                    @if ($usaha->slogan)<p class="text-sm italic text-slate-500">{{ $usaha->slogan }}</p>@endif
                    <p class="mt-1 text-sm text-slate-600">
                        <span class="font-semibold" style="color: {{ $warna }}">{{ $usaha->category?->nama_kategori }}</span> ·
                        {{ $usaha->kota_kabupaten }}{{ $usaha->provinsi ? ', '.$usaha->provinsi : '' }}
                        @if ($rata) · <span class="font-semibold text-amber-700">★ {{ number_format($rata, 1) }}</span> ({{ $jumlah }} ulasan)@endif
                    </p>
                    <span @class(['mt-2 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold', 'bg-emerald-50 text-emerald-700' => $buka['buka'], 'bg-slate-100 text-slate-600' => ! $buka['buka']])>
                        <x-icon name="clock" class="size-3.5" /> {{ $buka['teks'] }}</span>
                </div>
                @if ($usaha->latitude)
                <div class="flex w-full gap-2 sm:w-auto">
                    <a href="{{ $usaha->getDirectionsLink() }}" target="_blank" rel="noopener" @click="kirim('click_route')" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-purple-900 px-6 py-3 text-sm font-bold text-white hover:bg-purple-800"><x-icon name="navigation" class="size-4" /> Rute</a>
                    @if ($waLink)<a href="{{ $waLink }}" target="_blank" rel="noopener" @click="kirim('click_contact')" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-purple-200 px-6 py-3 text-sm font-bold text-purple-900 hover:bg-purple-50"><x-icon name="phone" class="size-4" /> WhatsApp</a>@endif
                </div>
                @endif
            </div>
        </div>

        <div class="mt-6 grid gap-6 pb-12 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="mb-2 font-bold text-slate-900">Tentang Usaha</h2>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $usaha->deskripsi ?: 'Pemilik belum menambahkan deskripsi.' }}</p>
                    @if ($usaha->tags)<div class="mt-4 flex flex-wrap gap-2">@foreach ($usaha->tags as $t)<a href="{{ route('peta', ['q' => $t]) }}" class="rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-purple-900">#{{ $t }}</a>@endforeach</div>@endif
                    <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                        @foreach ([['Bentuk Usaha', $usaha->bentuk_usaha], ['Berdiri', $usaha->tahun_berdiri], ['Karyawan', $usaha->jumlah_karyawan ? config('amikom.jumlah_karyawan.'.$usaha->jumlah_karyawan) : null]] as [$k, $v])
                            @if ($v)<div><dt class="text-xs font-semibold uppercase text-slate-500">{{ $k }}</dt><dd class="font-semibold text-slate-800">{{ $v }}</dd></div>@endif
                        @endforeach
                    </dl>
                </section>

                @if ($galeri)
                    <section class="rounded-2xl border border-slate-200 bg-white p-6" x-data="{ besar: null }">
                        <h2 class="mb-3 font-bold text-slate-900">Galeri</h2>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach ($galeri as $g)<button type="button" @click="besar = '{{ $g }}'"><img src="{{ $g }}" alt="Foto galeri {{ $usaha->nama_usaha }}" class="aspect-square w-full rounded-xl object-cover" loading="lazy"></button>@endforeach
                        </div>
                        <div x-show="besar" x-cloak @click="besar = null" @keydown.escape.window="besar = null" class="fixed inset-0 z-[60] grid place-items-center bg-black/80 p-4"><img :src="besar" alt="" class="max-h-full max-w-full rounded-xl"></div>
                    </section>
                @endif

                @if ($produk->isNotEmpty())
                    <section id="produk" class="rounded-2xl border border-slate-200 bg-white p-6">
                        <h2 class="mb-3 font-bold text-slate-900">Produk & Layanan <span class="font-medium text-slate-500">({{ $produk->count() }})</span></h2>
                        <x-form.error name="jumlah" />
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($produk as $p)
                                <article class="relative flex flex-col overflow-hidden rounded-xl border border-slate-200 hover:shadow-md">
                                    <x-foto-produk :produk="$p" galeri class="aspect-[4/3] w-full" />
                                    <div class="flex flex-1 flex-col p-4">
                                        {{-- Tautannya melebar ke seluruh kartu. Tombol di kartu berada di atasnya. --}}
                                        <h3 class="break-words text-sm font-bold text-slate-900">@if ($bisaDibuka)<a href="{{ $p->url() }}" class="after:absolute after:inset-0 hover:underline">{{ $p->nama_produk }}</a>@else{{ $p->nama_produk }}@endif</h3>
                                        @if ($p->deskripsi_produk)<p class="mt-1 line-clamp-3 whitespace-pre-line text-xs text-slate-500">{{ $p->deskripsi_produk }}</p>@endif
                                        <div class="mt-auto flex items-center justify-between gap-2 pt-3">
                                            <span class="font-bold text-purple-900">{{ \App\Support\Rupiah::format($p->harga) }}</span>
                                            @if ($p->stock > 0)<span class="text-xs text-slate-500">Stok {{ number_format($p->stock, 0, ',', '.') }}</span>
                                            @else<span class="rounded-full bg-red-50 px-2.5 py-0.5 text-[11px] font-semibold text-red-700">Stok habis</span>@endif
                                        </div>
                                        @if ($bolehBeli && $p->stock > 0)
                                            <form method="POST" action="{{ route('keranjang.tambah', $p) }}" class="relative z-10 mt-3 flex flex-wrap items-start gap-2">
                                                @csrf
                                                <x-form.jumlah :id="'jumlah-'.$p->id" :max="$p->stock" :label="'jumlah '.$p->nama_produk" />
                                                <button class="flex min-h-10 flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-full bg-purple-900 px-4 py-2 text-xs font-bold text-white hover:bg-purple-800"><x-icon name="cart" class="size-4 shrink-0" /> Tambah ke Keranjang</button>
                                            </form>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Ulasan --}}
                <section id="ulasan" class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="mb-4 font-bold text-slate-900">Ulasan Pelanggan</h2>
                    @if ($jumlah)
                        <div class="mb-5 flex flex-wrap items-center gap-6">
                            <div class="text-center"><p class="text-4xl font-extrabold text-slate-900">{{ number_format($rata, 1) }}</p><p class="text-amber-700">{{ str_repeat('★', (int) round($rata)) }}</p><p class="text-xs text-slate-500">{{ $jumlah }} ulasan</p></div>
                            <div class="min-w-48 flex-1 space-y-1">
                                @foreach ([5, 4, 3, 2, 1] as $r)
                                    <div class="flex items-center gap-2 text-xs"><span class="w-3 text-slate-500">{{ $r }}</span>
                                        <div class="h-2 flex-1 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-amber-400" style="width: {{ ($distribusi[$r] ?? 0) / $jumlah * 100 }}%"></div></div>
                                        <span class="w-6 text-right text-slate-500">{{ $distribusi[$r] ?? 0 }}</span></div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($usaha->status_verifikasi === 'approved')
                        @guest
                            <p class="mb-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600"><a href="{{ route('login') }}" class="font-bold text-purple-800">Masuk</a> untuk menulis ulasan.</p>
                        @else
                            @if ($pemilik)
                                <p class="mb-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Anda tidak dapat mengulas usaha milik sendiri.</p>
                            @else
                                <form method="POST" action="{{ route('usaha.ulasan', $usaha) }}" class="mb-6 space-y-3 rounded-xl bg-slate-50 p-4" x-data="{ r: {{ (int) old('rating', $ulasanSaya?->rating ?? 0) }}, h: 0 }">
                                    @csrf
                                    <p class="text-sm font-bold text-slate-800">{{ $ulasanSaya ? 'Ubah ulasan Anda' : 'Tulis ulasan' }}</p>
                                    <div class="flex gap-1" role="radiogroup" aria-label="Rating">
                                        @foreach (range(1, 5) as $i)
                                            <button type="button" @click="r = {{ $i }}" @mouseenter="h = {{ $i }}" @mouseleave="h = 0" aria-label="{{ $i }} bintang" class="text-3xl leading-none" :class="(h || r) >= {{ $i }} ? 'text-amber-700' : 'text-slate-500'" x-text="(h || r) >= {{ $i }} ? '★' : '☆'">★</button>
                                        @endforeach
                                    </div>
                                    <input type="hidden" name="rating" :value="r">
                                    <textarea name="komentar" aria-label="Komentar ulasan" rows="3" maxlength="500" placeholder="Ceritakan pengalaman Anda (minimal 10 karakter, tanpa tautan)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">{{ old('komentar', $ulasanSaya?->komentar) }}</textarea>
                                    {{-- Honeypot anti-bot --}}
                                    <div class="absolute -left-[9999px]" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                                    @error('rating')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    @error('komentar')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    <button class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white">Kirim Ulasan</button>
                                </form>
                            @endif
                        @endguest
                    @endif

                    @forelse ($ulasan as $u)
                        <div class="border-t border-slate-100 py-4 first:border-0">
                            <div class="flex items-center justify-between"><p class="text-sm font-bold text-slate-900">{{ $u->nama_pengulas }}</p><p class="text-xs text-slate-500">{{ $u->created_at?->diffForHumans() }}</p></div>
                            <p class="text-sm text-amber-700" role="img" aria-label="{{ (int) $u->rating }} dari 5 bintang">{{ str_repeat('★', (int) $u->rating) }}{{ str_repeat('☆', 5 - (int) $u->rating) }}</p>
                            @if ($u->komentar)<p class="mt-1 text-sm text-slate-600">{{ $u->komentar }}</p>@endif
                            @if (auth()->user()?->isAdmin())@include('usaha.hapus-ulasan')@endif
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">Belum ada ulasan.</p>
                    @endforelse
                    {{ $ulasan->links() }}
                </section>
            </div>

            {{-- Sidebar --}}
            <aside class="space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="mb-3 font-bold text-slate-900">Lokasi</h2>
                    @if ($usaha->latitude)<div class="h-48 overflow-hidden rounded-xl border border-slate-200" x-data="petaTampil({ lat: {{ (float) $usaha->latitude }}, lng: {{ (float) $usaha->longitude }}, warna: '{{ $warna }}', ikon: @js($usaha->category?->ikonSvg() ?? '') })"><div x-ref="peta" class="size-full"></div></div>@endif
                    <p class="mt-3 text-sm text-slate-600">{{ $usaha->alamat_lengkap }}</p>
                    @if ($usaha->latitude)<p class="mt-1 text-xs text-slate-500">{{ number_format($usaha->jarakDariKampus(), 1, ',', '.') }} km dari kampus AMIKOM</p>@endif
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="mb-3 font-bold text-slate-900">Jam Operasional</h2>
                    @forelse ($jadwal as $g)
                        <div class="flex justify-between gap-3 py-1 text-sm"><span class="text-slate-600">{{ $g['label'] }}</span><span class="font-semibold {{ $g['jam'] ? 'text-slate-800' : 'text-slate-500' }}">{{ $g['jam'] ?? 'Tutup' }}</span></div>
                    @empty
                        <p class="text-sm text-slate-500">{{ $usaha->jam_operasional ?: 'Belum diisi.' }}</p>
                    @endforelse
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="mb-3 font-bold text-slate-900">Kontak</h2>
                    <ul class="space-y-2 text-sm">
                        @if ($waLink)<li><a href="{{ $waLink }}" target="_blank" rel="noopener" @click="kirim('click_contact')" class="font-semibold text-purple-800">WhatsApp +{{ $usaha->kontak_bisnis }}</a></li>@endif
                        @if ($usaha->email_bisnis)<li><a href="mailto:{{ $usaha->email_bisnis }}" @click="kirim('click_contact')" class="text-slate-700">{{ $usaha->email_bisnis }}</a></li>@endif
                        @if ($usaha->link_website_sosmed)<li><a href="{{ $usaha->link_website_sosmed }}" target="_blank" rel="noopener nofollow" class="break-all text-slate-700">{{ $usaha->link_website_sosmed }}</a></li>@endif
                        @if ($usaha->instagram)<li><a href="https://instagram.com/{{ $usaha->instagram }}" target="_blank" rel="noopener nofollow" class="text-slate-700">@ {{ $usaha->instagram }}</a></li>@endif
                    </ul>
                </section>

                @if ($usaha->alumniProfile)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h2 class="mb-2 font-bold text-slate-900">Pemilik</h2>
                        <p class="text-sm font-semibold text-slate-800">{{ $usaha->alumniProfile->nama_lengkap }}</p>
                        <p class="text-xs text-slate-500">{{ $usaha->alumniProfile->prodi }} · {{ $usaha->alumniProfile->badge }}</p>
                    </section>
                @endif

                @if ($usaha->status_verifikasi === 'approved' && ! $pemilik)
                    <section x-data="{ buka: {{ $errors->has('alasan_laporan') || $errors->has('deskripsi_laporan') ? 'true' : 'false' }} }" class="rounded-2xl border border-slate-200 bg-white p-5">
                        @guest
                            <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-500 hover:text-red-600"><x-icon name="flag" class="inline size-4" /> Laporkan usaha ini</a>
                        @else
                            @if ($laporanAktif)
                                <p class="text-sm text-slate-500"><x-icon name="flag" class="inline size-4" /> Laporan Anda sedang diproses admin.</p>
                            @else
                                <button type="button" @click="buka = !buka" class="text-sm font-semibold text-slate-500 hover:text-red-600"><x-icon name="flag" class="inline size-4" /> Laporkan usaha ini</button>
                                <form method="POST" action="{{ route('usaha.laporan', $usaha) }}" x-show="buka" x-cloak class="mt-3 space-y-2">
                                    @csrf
                                    <select name="alasan_laporan" aria-label="Alasan laporan" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                        <option value="">Pilih alasan…</option>
                                        @foreach (config('amikom.alasan_laporan') as $k => $t)<option value="{{ $k }}" @selected(old('alasan_laporan') === $k)>{{ $t }}</option>@endforeach
                                    </select>
                                    <textarea name="deskripsi_laporan" aria-label="Penjelasan laporan" rows="3" maxlength="1000" placeholder="Jelaskan singkat" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">{{ old('deskripsi_laporan') }}</textarea>
                                    @error('alasan_laporan')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    @error('deskripsi_laporan')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    <button class="w-full rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Kirim Laporan</button>
                                </form>
                            @endif
                        @endguest
                    </section>
                @endif
            </aside>
        </div>

        @if ($serupa->isNotEmpty())
            <section class="pb-14"><h2 class="mb-4 text-lg font-bold text-slate-900">Usaha Serupa</h2>
                <div class="grid gap-4 sm:grid-cols-3">@foreach ($serupa as $s)
                    <a href="{{ $s->url() }}" class="rounded-2xl border border-slate-200 bg-white p-4 hover:shadow-md"><p class="truncate font-bold text-slate-900">{{ $s->nama_usaha }}</p><p class="text-xs text-slate-500">{{ $s->category?->nama_kategori }} · {{ $s->kota_kabupaten }}</p></a>
                @endforeach</div></section>
        @endif
    </div>
</div>
@endsection
