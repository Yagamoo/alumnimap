@extends(auth()->user()->role === 'masyarakat' ? 'layouts.app' : 'layouts.portal')
@section('title', 'Forum B2B')
@section('content')
<div @class(['max-w-3xl', 'mx-auto px-4 py-8 sm:px-6' => auth()->user()->role === 'masyarakat'])>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Forum B2B</h1><p class="text-sm text-slate-500">Ruang alumni mencari mitra, supplier, dan investor.</p></div>
        @can('create', \App\Models\B2bForum::class)
            <a href="{{ route('forum.create') }}" class="inline-flex items-center gap-2 rounded-full bg-purple-900 px-5 py-2.5 text-sm font-semibold text-white"><x-icon name="plus" class="size-4" /> Tulis Postingan</a>
        @endcan
    </div>

    @if (! auth()->user()->isAdmin() && auth()->user()->cannot('create', \App\Models\B2bForum::class))
        <p class="mb-4 rounded-xl border border-purple-200 bg-purple-50 px-4 py-3 text-sm text-purple-900">Akun Anda hanya bisa membaca. {{ auth()->user()->role === 'alumni' ? 'Anda bisa menulis setelah admin DAK menyetujui ijazah atau SKL Anda.' : 'Menulis khusus alumni terverifikasi.' }}</p>
    @endif

    <form method="GET" action="{{ route('forum.index') }}" class="mb-5 flex flex-wrap gap-2" role="search">
        <input type="search" name="q" value="{{ $q }}" maxlength="200" aria-label="Cari judul atau isi" placeholder="Cari judul atau isi…" class="w-full min-w-0 rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm sm:w-auto sm:flex-1">
        <select name="kategori" aria-label="Kategori" class="min-w-0 flex-1 rounded-full border border-slate-200 bg-white px-3 py-2.5 text-sm sm:flex-none sm:px-4">
            <option value="">Semua kategori</option>
            @foreach (\App\Models\B2bForum::KATEGORI as $nilai => $label)<option value="{{ $nilai }}" @selected($kategori === $nilai)>{{ $label }}</option>@endforeach
        </select>
        <select name="status" aria-label="Status" class="min-w-0 flex-1 rounded-full border border-slate-200 bg-white px-3 py-2.5 text-sm sm:flex-none sm:px-4">
            <option value="">Semua status</option>
            @foreach (\App\Models\B2bForum::STATUS as $nilai => $label)<option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>@endforeach
        </select>
        {{-- Di HP tombolnya di baris sendiri, supaya teks kedua pilihan terbaca penuh. --}}
        <button class="w-full rounded-full bg-purple-900 px-6 py-2.5 text-sm font-semibold text-white sm:w-auto">Cari</button>
        @if ($q !== '' || $kategori || $status)<a href="{{ route('forum.index') }}" class="inline-flex w-full items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 sm:w-auto">Hapus filter</a>@endif
    </form>

    @if ($daftar->isEmpty())
        <p class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">{{ $q !== '' || $kategori || $status ? 'Tidak ada postingan yang cocok.' : 'Belum ada postingan.' }}</p>
    @else
        {{-- Linimasa: garis di belakang avatar hanya tampil mulai layar tablet. --}}
        <ol class="relative space-y-4 before:absolute before:inset-y-6 before:left-5.5 before:hidden before:w-px before:bg-slate-200 sm:before:block">
            @foreach ($daftar as $post)
                <li class="relative sm:pl-16">
                    <span class="absolute left-0 top-4 hidden rounded-full ring-4 ring-slate-50 sm:block">@include('forum.avatar', ['p' => $post->alumniProfile])</span>
                    <article class="rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-purple-200 hover:shadow-sm sm:p-5">
                        <div class="flex items-start gap-3">
                            <span class="sm:hidden">@include('forum.avatar', ['p' => $post->alumniProfile])</span>
                            <div class="min-w-0 flex-1">@include('forum.penulis', ['maks' => 2])</div>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">@include('forum.kategori', ['kategori' => $post->kategori_post])@include('forum.status', ['status' => $post->status_post])</div>
                        <h2 class="mt-2 break-words text-base font-bold leading-snug text-slate-900 sm:text-lg"><a href="{{ route('forum.show', $post) }}" class="hover:text-purple-800">{{ $post->judul_post }}</a></h2>
                        <p class="mt-1.5 line-clamp-3 break-words text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit($post->isi_post, 300) }}</p>
                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                            <a href="{{ route('forum.show', $post) }}" aria-label="Baca {{ $post->judul_post }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:border-purple-300 hover:text-purple-900">Baca Selengkapnya <x-icon name="arrow-right" class="size-3.5" /></a>
                            @include('forum.whatsapp-daftar')
                        </div>
                    </article>
                </li>
            @endforeach
        </ol>
    @endif
    <div class="mt-5">{{ $daftar->links() }}</div>
</div>
@endsection
