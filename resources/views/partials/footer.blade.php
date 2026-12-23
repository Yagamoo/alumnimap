@php
    $kolom = [
        'Layanan & Fitur' => [
            ['Peta Digital Interaktif', route('peta')],
            ['Katalog & Direktori Bisnis', route('direktori')],
            ['Forum B2B (segera hadir)', route('forum')],
            ['Pendaftaran Usaha Baru', route('usaha.create')],
            ['Indeks Pertumbuhan Alumni', '#'],
        ],
        'Bantuan & Regulasi' => [
            ['Pedoman Verifikasi Profil', '#'],
            ['Kebijakan Privasi', '#'],
            ['Syarat & Ketentuan', '#'],
            ['Pusat Bantuan & FAQ', '#'],
        ],
    ];
@endphp
<footer class="border-t border-slate-200 bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 pb-10 pt-16 sm:px-6 lg:px-8">
        <div class="grid gap-10 md:grid-cols-12">
            <div class="md:col-span-5">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    @include('partials.logo')
                    <span class="text-base font-bold text-slate-900">AlumniMap Amikom</span>
                </a>
                <p class="mt-5 max-w-sm text-sm leading-relaxed text-slate-500">
                    Direktori dan peta digital usaha milik alumni Universitas AMIKOM Yogyakarta di Indonesia.
                </p>
            </div>

            @foreach ($kolom as $judul => $link)
                <div class="md:col-span-2 lg:col-span-2">
                    <h3 class="text-sm font-semibold text-slate-900">{{ $judul }}</h3>
                    <ul class="mt-4 space-y-3 text-sm text-slate-500">
                        @foreach ($link as [$label, $url])
                            <li><a href="{{ $url }}" class="transition hover:text-purple-900">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            <div class="md:col-span-3">
                <h3 class="text-sm font-semibold text-slate-900">Kampus</h3>
                <address class="mt-4 text-sm not-italic leading-relaxed text-slate-500">
                    Kampus Terpadu Universitas AMIKOM Yogyakarta, Jl. Ring Road Utara, Condongcatur, Sleman, D.I. Yogyakarta 55283
                </address>
            </div>
        </div>

        <div class="mt-12 flex flex-col gap-4 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} AlumniMap Amikom. Direktori usaha alumni Universitas AMIKOM Yogyakarta.</p>
            <div class="flex gap-6">
                <a href="#" class="hover:text-purple-900">Privasi</a>
                <a href="#" class="hover:text-purple-900">Legalitas</a>
                <a href="#" class="hover:text-purple-900">Peta Situs</a>
            </div>
        </div>
    </div>
</footer>
