@extends(auth()->user()->role === 'masyarakat' ? 'layouts.app' : 'layouts.portal')
@section('title', 'Forum B2B')
@section('content')
<div @class(['max-w-4xl', 'mx-auto px-4 py-8 sm:px-6' => auth()->user()->role === 'masyarakat'])>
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
        <select name="kategori" aria-label="Kategori" class="min-w-0 flex-1 rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm sm:flex-none">
            <option value="">Semua kategori</option>
            @foreach (\App\Models\B2bForum::KATEGORI as $nilai => $label)<option value="{{ $nilai }}" @selected($kategori === $nilai)>{{ $label }}</option>@endforeach
        </select>
        <button class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-semibold text-white">Cari</button>
        @if ($q !== '' || $kategori)<a href="{{ route('forum.index') }}" class="inline-flex items-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600">Hapus filter</a>@endif
    </form>

    <div class="space-y-3">
        @forelse ($daftar as $post)
            <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="min-w-0 break-words font-bold text-slate-900"><a href="{{ route('forum.show', $post) }}" class="hover:text-purple-800">{{ $post->judul_post }}</a></h2>
                    @include('forum.kategori', ['kategori' => $post->kategori_post])
                </div>
                <p class="mb-3 mt-1.5 line-clamp-3 break-words text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit($post->isi_post, 300) }}</p>
                @include('forum.penulis', ['maks' => 2])
            </article>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">{{ $q !== '' || $kategori ? 'Tidak ada postingan yang cocok.' : 'Belum ada postingan.' }}</p>
        @endforelse
    </div>
    <div class="mt-5">{{ $daftar->links() }}</div>
</div>
@endsection
