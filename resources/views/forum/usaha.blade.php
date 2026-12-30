{{-- Kartu satu usaha penulis. Tautannya sengaja tidak memakai kirim(), jadi klik dari forum tidak masuk statistik usaha. --}}
@php
    $gambar = $b->logoUrl() ?? $b->coverUrl();
    $warna = $b->category?->warna() ?? '#581C87';
@endphp
<section class="rounded-2xl border border-slate-200 bg-white p-5" data-usaha="{{ $b->id }}">
    <div class="flex items-start gap-3">
        <div class="size-14 shrink-0 overflow-hidden rounded-xl" style="background: {{ $warna }}">
            @if ($gambar)<img src="{{ $gambar }}" alt="" class="size-full object-cover" loading="lazy">
            @else<span class="grid size-full place-items-center text-base font-extrabold text-white" aria-hidden="true">{{ $b->inisial() }}</span>@endif
        </div>
        <div class="min-w-0">
            <h3 class="break-words font-bold leading-snug text-slate-900">{{ $b->nama_usaha }}</h3>
            <p class="text-xs font-semibold" style="color: {{ $warna }}">{{ $b->category?->nama_kategori }}</p>
            <p class="mt-0.5 text-xs text-slate-500">@if ($b->reviews_count)<span class="font-semibold text-amber-700">★ {{ number_format($b->reviews_avg_rating, 1) }}</span> ({{ $b->reviews_count }} ulasan)@else Belum ada ulasan @endif</p>
        </div>
    </div>
    @if ($b->deskripsi)<p class="mt-3 break-words text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit($b->deskripsi, 140) }}</p>@endif
    <dl class="mt-3 space-y-2 text-sm text-slate-600">
        <div class="flex gap-2"><dt><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-slate-500" /><span class="sr-only">Alamat</span></dt><dd class="min-w-0 break-words">{{ $b->alamat_lengkap }}</dd></div>
        <div class="flex gap-2"><dt><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-slate-500" /><span class="sr-only">Jam buka</span></dt><dd class="min-w-0">{{ $b->jadwal_operasional ? $b->statusBuka()['teks'] : ($b->jam_operasional ?: 'Jam operasional belum diisi') }}</dd></div>
        @if ($b->kontak_bisnis)<div class="flex gap-2"><dt><x-icon name="phone" class="mt-0.5 size-4 shrink-0 text-slate-500" /><span class="sr-only">WhatsApp bisnis</span></dt><dd>+{{ $b->kontak_bisnis }}</dd></div>@endif
        @if ($b->email_bisnis)<div class="flex gap-2"><dt><x-icon name="mail" class="mt-0.5 size-4 shrink-0 text-slate-500" /><span class="sr-only">Email bisnis</span></dt><dd class="min-w-0 break-all">{{ $b->email_bisnis }}</dd></div>@endif
    </dl>
    <div class="mt-4 space-y-2">
        @if ($b->kontak_bisnis && $post->bisaDihubungi(auth()->user()))
            <a href="{{ $b->whatsappLink($post->pesanWhatsapp($b)) }}" target="_blank" rel="noopener" data-wa class="flex items-center justify-center gap-2 rounded-full bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white"><x-icon name="phone" class="size-4" /> Hubungi lewat WhatsApp</a>
        @endif
        <div class="flex gap-2">
            <a href="{{ $b->url() }}" class="flex flex-1 items-center justify-center rounded-full border border-purple-200 px-3 py-2 text-xs font-bold text-purple-900 hover:bg-purple-50">Lihat Usaha</a>
            @if ($b->latitude)<a href="{{ $b->getDirectionsLink() }}" target="_blank" rel="noopener" class="flex flex-1 items-center justify-center gap-1.5 rounded-full border border-purple-200 px-3 py-2 text-xs font-bold text-purple-900 hover:bg-purple-50"><x-icon name="navigation" class="size-3.5" /> Rute</a>@endif
        </div>
    </div>
</section>
