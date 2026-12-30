{{-- Butuh $post (dengan denganPenulis) dan $maks (jumlah tautan usaha, 0 = tidak ditampilkan karena sudah ada kartunya). NIM, email, dan nomor pribadi tidak ditampilkan. --}}
@php
    $p = $post->alumniProfile;
    $usaha = $p->businesses;
    $tampil = $usaha->take($maks);
@endphp
<div class="text-xs text-slate-500">
    <p class="break-words"><span class="text-sm font-bold text-slate-900">{{ $p->nama_lengkap }}</span>
        @if (auth()->user()->isAdmin() && ! $p->user)<span class="ml-1 rounded-full bg-red-50 px-2 py-0.5 font-semibold text-red-700">Akun dihapus</span>
        @elseif (auth()->user()->isAdmin() && $p->user->isSuspended())<span class="ml-1 rounded-full bg-red-50 px-2 py-0.5 font-semibold text-red-700">Akun disuspend</span>@endif
    </p>
    <p class="mt-0.5 break-words">{{ $p->prodi }}, masuk {{ $p->tahun_masuk }} · <time datetime="{{ $post->created_at->toIso8601String() }}" title="{{ $post->created_at->translatedFormat('d M Y H:i') }} WIB">{{ $post->created_at->diffForHumans() }}</time>@if (! $maks) ({{ $post->created_at->translatedFormat('d M Y H:i') }} WIB)@endif
        @if ($post->pernahDiubah())<span data-diubah title="Diubah {{ $post->updated_at->translatedFormat('d M Y H:i') }} WIB">· diubah</span>@endif</p>
    @if ($tampil->isNotEmpty())
        <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1">
            @foreach ($tampil as $b)
                <a href="{{ $b->url() }}" class="inline-flex min-w-0 max-w-full items-center gap-1 font-semibold text-purple-800 hover:underline"><x-icon name="store" class="size-3.5 shrink-0" /><span class="truncate">{{ $b->nama_usaha }}</span></a>
            @endforeach
            @if ($usaha->count() > $tampil->count())<span>+{{ $usaha->count() - $tampil->count() }} usaha lain</span>@endif
        </p>
    @endif
</div>
