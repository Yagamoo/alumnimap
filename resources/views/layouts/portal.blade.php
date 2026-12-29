<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif AlumniMap Amikom</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
@php
    $user = auth()->user();
    $admin = $user->isAdmin();
    if ($admin) {
        $antrian = [
            'alumni' => \App\Models\AlumniProfile::akunAda()->where('status_verifikasi', 'pending')->count(),
            'usaha' => \App\Models\Business::where('status_verifikasi', 'pending')->count(),
            'laporan' => \App\Models\BusinessReport::whereIn('status_laporan', ['pending', 'investigasi'])->count(),
            'pesanan' => \App\Models\MasalahPesanan::terbuka()->count() + \App\Models\Order::berjalan()->milikPenjualDisuspend()->count(),
            'pencairan' => \App\Models\PencairanDana::whereIn('status', \App\Models\PencairanDana::AKTIF)->count(),
        ];
        $menu = [
            ['Pusat Kendali', route('admin.dashboard'), 'grid', 'admin.dashboard', null],
            ['Verifikasi Alumni', route('admin.alumni.index'), 'graduation-cap', 'admin.alumni.*', $antrian['alumni']],
            ['Verifikasi Usaha', route('admin.usaha.index'), 'store', 'admin.usaha.*', $antrian['usaha']],
            ['Manajemen Data', route('admin.data.index'), 'database', 'admin.data.*', null],
            ['Laporan & Moderasi', route('admin.laporan.index'), 'flag', 'admin.laporan.*', $antrian['laporan']],
            ['Pesanan Bermasalah', route('admin.pesanan.index'), 'alert', 'admin.pesanan.*', $antrian['pesanan']],
            ['Pencairan Dana', route('admin.pencairan.index'), 'wallet', 'admin.pencairan.*', $antrian['pencairan']],
            ['Forum B2B', route('forum.index'), 'network', 'forum.*', null],
            ['Audit Log', route('admin.audit.index'), 'history', 'admin.audit.*', null],
        ];
    } else {
        $pesananBaru = \App\Models\Order::where('status_pembayaran', 'settlement')->where('status_pesanan', 'baru')
            ->whereIn('business_id', $user->alumniProfile?->businesses()->withTrashed()->select('id') ?? [])->count();
        $menu = [
            ['Dashboard Usaha', route('portal.dashboard'), 'grid', 'portal.dashboard', null],
            ['Statistik', route('portal.statistik'), 'bar-chart', 'portal.statistik', null],
            ['Usaha Saya', route('portal.usaha.index'), 'store', 'portal.usaha.*', null],
            ['Tambah Usaha', route('portal.usaha.create'), 'plus', 'portal.usaha.create', null],
            ['Pesanan Masuk', route('portal.pesanan.index'), 'clipboard', 'portal.pesanan.*', $pesananBaru],
            ['Pencairan Dana', route('portal.pencairan.index'), 'wallet', 'portal.pencairan.*', null],
            ['Katalog Produk', route('portal.produk.index'), 'shopping-bag', 'portal.produk.*', null],
            ['Voucher Promo', route('portal.voucher.index'), 'tag', 'portal.voucher.*', null],
            ['Forum B2B', route('forum.index'), 'network', 'forum.*', null],
        ];
    }
    $luar = [
        ['Eksplor Peta', route('peta'), 'map-pin'],
        ['Beranda', route('beranda'), 'home'],
    ];
@endphp
<body class="min-h-screen bg-slate-50 font-sans text-slate-700 antialiased" x-data="{ nav: false }">
    <div class="flex min-h-screen">
        <div x-show="nav" x-cloak @click="nav = false" class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"></div>

        <aside :class="nav ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform lg:sticky lg:top-0 lg:h-screen">
            <div class="flex h-16 items-center justify-between border-b border-slate-100 pl-5 pr-3">
                <a href="{{ route('peta') }}" class="flex items-center gap-2.5">
                    @include('partials.logo')
                    <span class="text-[17px] font-bold tracking-tight text-slate-900">AlumniMap</span>
                </a>
                @include('partials.lonceng')
            </div>
            <p class="px-5 pb-1 pt-5 text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $admin ? 'Admin DAK' : 'Portal Alumni' }}</p>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3">
                @foreach ($menu as [$label, $url, $ikon, $pola, $badge])
                    @php $aktif = request()->routeIs($pola) && ! ($pola === 'portal.usaha.*' && request()->routeIs('portal.usaha.create')); @endphp
                    <a href="{{ $url }}" @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                        'bg-purple-900 text-white' => $aktif,
                        'text-slate-600 hover:bg-slate-100' => ! $aktif,
                    ])>
                        <x-icon :name="$ikon" class="size-4.5" />
                        <span class="flex-1">{{ $label }}</span>
                        @if ($badge)
                            <span data-badge="{{ $pola }}:{{ $badge }}" class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-amber-950">{{ $badge }}</span>
                        @endif
                    </a>
                @endforeach
                <div class="my-3 border-t border-slate-100"></div>
                @foreach ($luar as [$label, $url, $ikon])
                    <a href="{{ $url }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500 hover:bg-slate-100">
                        <x-icon :name="$ikon" class="size-4.5" /> {{ $label }}
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-slate-100 p-3">
                <div class="flex items-center gap-2.5 px-2 pb-2">
                    <span class="grid size-9 place-items-center rounded-full bg-purple-100 text-sm font-bold text-purple-900">{{ \Illuminate\Support\Str::of($user->display_name)->substr(0, 1)->upper() }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $user->display_name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                        <x-icon name="log-out" class="size-4" /> Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:hidden">
                <button type="button" @click="nav = true" class="rounded-lg p-2 hover:bg-slate-100" aria-label="Buka menu"><x-icon name="menu" class="size-5" /></button>
                <span class="min-w-0 flex-1 truncate font-bold text-slate-900">@yield('title', 'AlumniMap')</span>
                @include('partials.lonceng')
            </header>
            @include('partials.flash')
            <main class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
