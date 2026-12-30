@props(['produk', 'galeri' => false])
@php $foto = $produk->fotoUrls(); @endphp
{{-- Foto produk. Dengan `galeri`, semua foto bisa digeser. Tanpa foto, tampil placeholder. --}}
<div {{ $attributes->class(['relative overflow-hidden bg-slate-100']) }} @if ($galeri && count($foto) > 1) x-data="{ i: 0, n: {{ count($foto) }} }" @endif>
    @forelse ($galeri ? $foto : array_slice($foto, 0, 1) as $url)
        <img src="{{ $url }}" alt="Foto {{ $produk->nama_produk }}" class="absolute inset-0 size-full object-cover" loading="lazy"
             @if ($galeri && count($foto) > 1) x-show="i === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif @endif>
    @empty
        <div class="grid size-full place-items-center text-slate-500" role="img" aria-label="Belum ada foto">
            <x-icon name="image" class="size-8 max-w-[60%]" />
            @if ($galeri)<span class="absolute bottom-3 text-xs">Belum ada foto</span>@endif
        </div>
    @endforelse
    @if ($galeri && count($foto) > 1)
        <button type="button" @click="i = (i - 1 + n) % n" aria-label="Foto sebelumnya" class="absolute left-2 z-10 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-slate-700 shadow"><x-icon name="chevron-left" class="size-4" /></button>
        <button type="button" @click="i = (i + 1) % n" aria-label="Foto berikutnya" class="absolute right-2 z-10 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-slate-700 shadow"><x-icon name="chevron-right" class="size-4" /></button>
        <span class="absolute bottom-2 right-2 rounded-full bg-slate-900/70 px-2 py-0.5 text-[11px] font-semibold text-white"><span x-text="i + 1">1</span>/{{ count($foto) }}</span>
    @endif
</div>
