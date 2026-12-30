{{-- Kartu usaha penjual. Klik rute dan kontak dihitung di statistik, sama seperti di halaman usaha. --}}
@php
    $gambar = $usaha->logoUrl() ?? $usaha->coverUrl();
    $warna = $usaha->category?->warna() ?? '#581C87';
    $wa = $usaha->whatsappLink("Halo {$usaha->nama_usaha}, saya ingin bertanya tentang produk {$produk->nama_produk} di AlumniMap.");
    $tombol = 'flex flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-full border border-purple-200 px-3 py-2.5 text-xs font-bold text-purple-900 hover:bg-purple-50';
@endphp
<section aria-label="Usaha penjual" class="mt-6 rounded-2xl border border-slate-200 bg-white p-5" x-data="interaksi('{{ route('usaha.interaksi', $usaha) }}')">
    <div class="flex items-start gap-3">
        <div class="size-14 shrink-0 overflow-hidden rounded-xl" style="background: {{ $warna }}">
            @if ($gambar)<img src="{{ $gambar }}" alt="" class="size-full object-cover" loading="lazy">
            @else<span class="grid size-full place-items-center text-base font-extrabold text-white" aria-hidden="true">{{ $usaha->inisial() }}</span>@endif
        </div>
        <div class="min-w-0">
            <h2 class="break-words font-bold leading-snug text-slate-900">{{ $usaha->nama_usaha }}</h2>
            <p class="text-xs font-semibold" style="color: {{ $warna }}">{{ $usaha->category?->nama_kategori }}</p>
            <p class="mt-0.5 text-xs text-slate-500">@if ($usaha->reviews_count)<span class="font-semibold text-amber-700">★ {{ number_format($usaha->reviews_avg_rating, 1) }}</span> ({{ $usaha->reviews_count }} ulasan)@else Belum ada ulasan @endif · {{ $usaha->kota_kabupaten }}</p>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        <a href="{{ $usaha->url() }}" class="{{ $tombol }}"><x-icon name="store" class="size-3.5" /> Lihat Usaha</a>
        @if ($usaha->latitude)<a href="{{ $usaha->getDirectionsLink() }}" target="_blank" rel="noopener" @click="kirim('click_route')" class="{{ $tombol }}"><x-icon name="navigation" class="size-3.5" /> Rute</a>@endif
        @if ($wa && ! $pemilik)<a href="{{ $wa }}" target="_blank" rel="noopener" @click="kirim('click_contact')" class="{{ $tombol }}"><x-icon name="phone" class="size-3.5" /> WhatsApp</a>@endif
    </div>
</section>
