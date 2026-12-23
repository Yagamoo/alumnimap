@props(['aktif' => null])
<header class="sticky top-0 z-40 border-b border-neutral-200/60 bg-white/85 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-5 sm:px-8" x-data="{ buka: false }">
        <x-logo />

        <nav class="hidden items-center gap-1 md:flex" aria-label="Menu utama">
            <a href="{{ route('beranda') }}" class="nav-tautan" @if ($aktif === 'beranda') aria-current="page" @endif>Beranda</a>
            <a href="{{ route('forum.index') }}" class="nav-tautan">Forum B2B</a>
            @auth
                <a href="{{ route('dashboard') }}" class="nav-tautan" @if ($aktif === 'dashboard') aria-current="page" @endif>Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="nav-tautan" @if ($aktif === 'masuk') aria-current="page" @endif>Masuk</a>
            @endauth
        </nav>

        <div class="flex items-center gap-3">
            @auth
                <span class="hidden text-sm font-semibold text-neutral-700 sm:block">{{ \Illuminate\Support\Str::limit(auth()->user()->display_name, 24) }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="inline-flex items-center gap-2 rounded-full bg-brand px-5 py-2 text-[13px] font-bold text-white hover:bg-purple-800">
                        <x-icon name="log-out" class="size-4" /> Keluar
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="rounded-full bg-brand px-5 py-2 text-[13px] font-bold text-white hover:bg-purple-800">Masuk</a>
            @endauth
            <button type="button" class="grid size-9 place-items-center rounded-lg text-neutral-600 hover:bg-neutral-100 md:hidden" @click="buka = !buka" :aria-expanded="buka" aria-label="Buka menu">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>

        <nav x-cloak x-show="buka" x-transition.opacity class="absolute inset-x-0 top-16 border-b border-neutral-200 bg-white p-4 md:hidden" aria-label="Menu seluler">
            <a href="{{ route('beranda') }}" class="block rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-50">Beranda</a>
            <a href="{{ route('forum.index') }}" class="block rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-50">Forum B2B</a>
            @auth
                <a href="{{ route('dashboard') }}" class="block rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-50">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="block rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-50">Masuk</a>
            @endauth
        </nav>
    </div>
</header>
