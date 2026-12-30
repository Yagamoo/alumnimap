@extends(auth()->user()->role === 'masyarakat' ? 'layouts.app' : 'layouts.portal')
@section('title', $post->judul_post)
@section('content')
<div @class(['max-w-6xl', 'mx-auto px-4 py-8 sm:px-6' => auth()->user()->role === 'masyarakat']) x-data="{ hapus: @js($errors->has('alasan')) }">
    <a href="{{ route('forum.index') }}" class="text-xs font-semibold text-purple-800">← Kembali ke forum</a>
    <div @class(['mt-3 grid items-start gap-5', 'lg:grid-cols-[minmax(0,1fr)_20rem]' => $post->alumniProfile->businesses->isNotEmpty()])>
    <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
        <div class="flex flex-wrap gap-2">@include('forum.kategori', ['kategori' => $post->kategori_post])@include('forum.status', ['status' => $post->status_post])</div>
        <h1 class="mt-3 break-words text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">{{ $post->judul_post }}</h1>
        <div class="mt-4 flex items-start gap-3 border-b border-slate-100 pb-4">@include('forum.avatar', ['p' => $post->alumniProfile])<div class="min-w-0 flex-1">@include('forum.penulis', ['maks' => 0])</div></div>
        <div class="mt-4 whitespace-pre-wrap break-words text-sm leading-relaxed text-slate-700">{{ $post->isi_post }}</div>
        @unless ($post->terbuka())
            <p class="mt-5 rounded-xl bg-slate-100 p-3 text-sm text-slate-700">{{ $post->status_post === 'bermitra' ? 'Penulis sudah menemukan mitra.' : 'Penulis menandai postingan ini sudah selesai.' }} Postingan ini hanya bisa dibaca.</p>
        @endunless
        @can('ubahStatus', $post)@include('forum.ubah-status')@endcan
        @canany(['update', 'delete'], $post)
            <div class="mt-6 flex gap-4 border-t border-slate-100 pt-4 text-sm font-bold">
                <a href="{{ route('forum.edit', $post) }}" class="text-purple-800">Ubah</a>
                <button type="button" @click="hapus = true" class="text-red-700">Hapus</button>
            </div>
        @elseif (auth()->user()->isAdmin())
            <div class="mt-6 border-t border-slate-100 pt-4"><button type="button" @click="hapus = true" class="text-sm font-bold text-red-700">Hapus postingan</button></div>
        @endcanany
    </article>
    @if ($post->alumniProfile->businesses->isNotEmpty())
        <aside id="usaha" class="min-w-0 scroll-mt-24 space-y-4">
            <h2 class="font-bold text-slate-900">Usaha Penulis</h2>
            @foreach ($post->alumniProfile->businesses as $b)@include('forum.usaha')@endforeach
        </aside>
    @endif
    </div>

    @php $admin = auth()->user()->isAdmin(); @endphp
    @if ($admin || auth()->user()->can('delete', $post))
        <div x-show="hapus" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="judul-hapus" @keydown.escape.window="hapus = false">
            <form method="POST" action="{{ $admin ? route('admin.forum.hapus', $post) : route('forum.destroy', $post) }}" @click.outside="hapus = false" class="w-full max-w-sm space-y-3 rounded-2xl bg-white p-6">
                @csrf @method('DELETE')
                <h2 id="judul-hapus" class="text-lg font-bold text-slate-900">Hapus postingan ini?</h2>
                @if ($admin)
                    <div><label for="alasan" class="mb-1.5 block text-sm font-semibold text-slate-700">Alasan (dikirim ke penulis)</label>
                        <textarea id="alasan" name="alasan" rows="3" required minlength="5" maxlength="400" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">{{ is_string(old('alasan')) ? old('alasan') : '' }}</textarea>
                        <x-form.error name="alasan" /></div>
                @else
                    <p class="text-sm text-slate-500">Postingan yang dihapus tidak bisa dikembalikan.</p>
                @endif
                <div class="flex gap-2"><button type="button" @click="hapus = false" class="flex-1 rounded-full border border-slate-200 py-2.5 text-sm font-semibold">Batal</button>
                    <button class="flex-1 rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Ya, Hapus</button></div>
            </form>
        </div>
    @endif
</div>
@endsection
