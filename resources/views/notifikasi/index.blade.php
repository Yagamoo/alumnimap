@extends(auth()->user()->role === 'masyarakat' ? 'layouts.app' : 'layouts.portal')
@section('title', 'Notifikasi')
@section('content')
<div @class(['max-w-3xl', 'mx-auto px-4 py-8 sm:px-6' => auth()->user()->role === 'masyarakat'])>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Notifikasi</h1>
        @if ($notifikasi->contains(fn ($n) => ! $n->dibaca_at))
            <form method="POST" action="{{ route('notifikasi.baca-semua') }}">@csrf<button class="text-sm font-semibold text-purple-800">Tandai semua sudah dibaca</button></form>
        @endif
    </div>
    <ul class="space-y-2">
        @forelse ($notifikasi as $n)
            <li><a href="{{ route('notifikasi.buka', $n) }}" @class(['block rounded-2xl border p-4 transition hover:border-purple-300', 'border-purple-200 bg-purple-50' => ! $n->dibaca_at, 'border-slate-200 bg-white' => $n->dibaca_at])>
                <span class="flex items-start justify-between gap-3"><span class="text-sm font-bold text-slate-900">{{ $n->judul }}@unless ($n->dibaca_at)<span class="sr-only"> (belum dibaca)</span>@endunless</span><span class="shrink-0 text-xs text-slate-500">{{ $n->created_at->diffForHumans() }}</span></span>
                <span class="mt-1 block whitespace-pre-line break-words text-sm text-slate-600">{{ $n->pesan }}</span></a></li>
        @empty
            <li class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">Belum ada notifikasi.</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $notifikasi->links() }}</div>
</div>
@endsection
