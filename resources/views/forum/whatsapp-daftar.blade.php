{{-- Nomornya hanya kontak bisnis usaha yang disetujui. Jika usahanya lebih dari satu, pembaca memilihnya di halaman detail. --}}
@php $usahaPenulis = $post->alumniProfile->businesses; @endphp
@if ($usahaPenulis->contains(fn ($b) => filled($b->kontak_bisnis)) && $post->bisaDihubungi(auth()->user()))
    @if ($usahaPenulis->count() === 1)
        <a href="{{ $usahaPenulis[0]->whatsappLink($post->pesanWhatsapp($usahaPenulis[0])) }}" target="_blank" rel="noopener" data-wa class="inline-flex items-center gap-1.5 rounded-full bg-emerald-700 px-4 py-2 text-xs font-bold text-white"><x-icon name="phone" class="size-3.5" /> Hubungi lewat WhatsApp</a>
    @else
        <a href="{{ route('forum.show', $post) }}#usaha" data-pilih-usaha class="inline-flex items-center gap-1.5 rounded-full bg-emerald-700 px-4 py-2 text-xs font-bold text-white"><x-icon name="store" class="size-3.5" /> Pilih Usaha untuk Dihubungi</a>
    @endif
@endif
