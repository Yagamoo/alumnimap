@php
    $menu = [
        ['Eksplor Peta', route('peta'), request()->routeIs('peta')],
        ['Beranda', route('beranda'), request()->routeIs('beranda')],
        ['Forum B2B', route('forum.index'), request()->routeIs('forum.*')],
    ];
    if (auth()->user()?->bisaBelanja()) {
        $menu[] = ['Pesanan Saya', route('pesanan.index'), request()->routeIs('pesanan.*')];
    }
    if (auth()->check() && in_array(auth()->user()->role, ['admin', 'alumni'])) {
        $menu[] = [auth()->user()->role === 'alumni' ? 'Dashboard Usaha' : 'Dashboard', auth()->user()->dashboardUrl(), false];
    }
    $jumlahKeranjang = auth()->user()?->bisaBelanja() ? (int) auth()->user()->cartItems()->sum('jumlah') : null;
@endphp
<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/85 backdrop-blur-md">
    <nav class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2 sm:gap-4 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('peta') }}" class="flex items-center gap-2.5">
            @include('partials.logo')
            <span class="text-[17px] font-bold tracking-tight text-slate-900">AlumniMap</span>
            <span class="hidden text-sm font-semibold text-purple-800 xl:inline">Amikom</span>
        </a>

        <div class="hidden items-center gap-1 lg:flex">
            @foreach ($menu as [$label, $url, $aktif])
                <a href="{{ $url }}" @class([
                    'whitespace-nowrap rounded-full px-3 py-2 text-sm font-medium transition xl:px-4',
                    'bg-slate-100 text-slate-900' => $aktif,
                    'text-slate-600 hover:text-slate-900' => ! $aktif,
                ])>{{ $label }}</a>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            @if ($jumlahKeranjang !== null)
                <a href="{{ route('keranjang.index') }}" data-jumlah-keranjang="{{ $jumlahKeranjang }}" aria-label="Keranjang, {{ $jumlahKeranjang }} barang"
                   class="relative grid size-10 place-items-center rounded-full text-slate-700 hover:bg-slate-100">
                    <x-icon name="cart" class="size-5" />
                    @if ($jumlahKeranjang)<span class="absolute right-0 top-0 grid h-5 min-w-5 place-items-center rounded-full bg-purple-900 px-1 text-[11px] font-bold text-white">{{ $jumlahKeranjang > 99 ? '99+' : $jumlahKeranjang }}</span>@endif
                </a>
            @endif
            @auth
                @include('partials.lonceng')
                <div x-data="{ menu: false }" class="relative hidden lg:block">
                    <button type="button" @click="menu = !menu" @click.outside="menu = false"
                            class="flex items-center gap-2 rounded-full border border-slate-200 py-1.5 pl-1.5 pr-3 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        <span class="grid size-7 place-items-center rounded-full bg-purple-100 text-xs font-bold text-purple-900">
                            {{ \Illuminate\Support\Str::of(auth()->user()->display_name)->substr(0, 1)->upper() }}
                        </span>
                        <span class="max-w-24 truncate xl:max-w-36">{{ auth()->user()->display_name }}</span>
                        <x-icon name="chevron-down" class="size-4 text-slate-500" />
                    </button>
                    <div x-show="menu" x-cloak x-transition
                         class="absolute right-0 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-900/5">
                        <div class="px-3 py-2">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->display_name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                            @if (auth()->user()->role === 'alumni' && auth()->user()->status_verifikasi === 'pending')
                                <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700">
                                    <x-icon name="history" class="size-3" /> Menunggu verifikasi DAK
                                </span>
                            @elseif (auth()->user()->status_verifikasi === 'approved' && auth()->user()->role === 'alumni')
                                <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                    <x-icon name="badge-check" class="size-3" /> Alumni terverifikasi
                                </span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 pt-1">
                            @csrf
                            <button class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                <x-icon name="log-out" class="size-4" /> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('register') }}" class="hidden rounded-full border border-purple-200 px-5 py-2 text-sm font-semibold text-purple-900 transition hover:bg-purple-50 lg:inline-flex">Daftar</a>
                <a href="{{ route('login') }}"
                   class="inline-flex rounded-full bg-purple-900 px-4 py-2 lg:px-5 text-sm font-semibold text-white shadow-sm shadow-purple-900/20 transition hover:bg-purple-800">
                    Masuk
                </a>
            @endauth

            <button type="button" @click="open = !open" class="grid size-10 place-items-center rounded-full text-slate-700 hover:bg-slate-100 lg:hidden" :aria-expanded="open" aria-label="Buka menu">
                <x-icon name="menu" class="size-5" x-show="!open" />
                <x-icon name="x" class="size-5" x-show="open" x-cloak />
            </button>
        </div>
    </nav>

    {{-- Menu mobile --}}
    <div x-show="open" x-cloak x-transition class="border-t border-slate-100 bg-white px-4 pb-4 pt-2 lg:hidden">
        @foreach ($menu as [$label, $url, $aktif])
            <a href="{{ $url }}" @class(['block rounded-xl px-3 py-2.5 text-sm font-medium', 'bg-slate-100 text-slate-900' => $aktif, 'text-slate-600' => ! $aktif])>{{ $label }}</a>
        @endforeach
        @auth
            <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-slate-100 pt-2">
                @csrf
                <p class="px-3 pb-2 text-xs text-slate-500">Masuk sebagai <span class="font-semibold text-slate-800">{{ auth()->user()->display_name }}</span></p>
                <button class="w-full rounded-xl px-3 py-2.5 text-left text-sm font-medium text-red-600">Keluar</button>
            </form>
        @else
            <div class="mt-2 grid grid-cols-2 gap-2">
                <a href="{{ route('register') }}" class="rounded-full border border-purple-200 px-5 py-2.5 text-center text-sm font-semibold text-purple-900">Daftar</a>
                <a href="{{ route('login') }}" class="rounded-full bg-purple-900 px-5 py-2.5 text-center text-sm font-semibold text-white">Masuk</a>
            </div>
        @endauth
    </div>
</header>
