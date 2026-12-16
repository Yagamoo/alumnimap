@php
    $kolom = [
        'Layanan & Fitur' => [
            ['Peta Digital Interaktif', route('peta')],
            ['Katalog & Direktori Bisnis', route('direktori')],
            ['Forum Kolaborasi B2B', route('forum')],
            ['Pendaftaran Usaha Baru', route('usaha.create')],
            ['Indeks Pertumbuhan Alumni', '#'],
        ],
        'Bantuan & Regulasi' => [
            ['Pedoman Verifikasi Profil', '#'],
            ['Kebijakan Privasi', '#'],
            ['Syarat & Ketentuan', '#'],
            ['Pusat Bantuan & FAQ', '#'],
            ['Hubungi Tim Pengelola', 'mailto:alumnimap@amikom.ac.id'],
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
                    Platform direktori geospasial terpadu bagi ekosistem wirausaha alumni Universitas AMIKOM Yogyakarta.
                    Mendorong kolaborasi lintas bidang dan penguatan jejaring bisnis berdaya saing global.
                </p>
                <span class="mt-6 inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                    <x-icon name="circle-check" class="size-3.5" /> Terverifikasi Resmi
                </span>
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
                <h3 class="text-sm font-semibold text-slate-900">Sekretariat Alumni</h3>
                <address class="mt-4 text-sm not-italic leading-relaxed text-slate-500">
                    Kampus Terpadu Universitas AMIKOM Yogyakarta, Jl. Ring Road Utara, Condongcatur, Sleman, D.I. Yogyakarta 55283
                </address>
                <p class="mt-4 text-xs leading-relaxed text-slate-500">
                    <a href="mailto:alumnimap@amikom.ac.id" class="hover:text-purple-900">alumnimap@amikom.ac.id</a><br>
                    +62 (274) 884201 - Ext 14
                </p>
            </div>
        </div>

        <div class="mt-12 flex flex-col gap-4 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} AlumniMap Amikom. Dikelola oleh Direktorat Kemahasiswaan &amp; Alumni Universitas AMIKOM Yogyakarta.</p>
            <div class="flex gap-6">
                <a href="#" class="hover:text-purple-900">Privasi</a>
                <a href="#" class="hover:text-purple-900">Legalitas</a>
                <a href="#" class="hover:text-purple-900">Peta Situs</a>
            </div>
        </div>
    </div>
</footer>
