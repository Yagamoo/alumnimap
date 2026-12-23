@php $k = config('amikom.kontak'); @endphp
<footer class="border-t border-neutral-200/70 bg-neutral-50">
    <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8">
        <div class="grid gap-10 md:grid-cols-[1.4fr_1fr_1fr_1.2fr]">
            <div>
                <x-logo />
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-neutral-500">Direktori dan peta digital usaha milik alumni Universitas AMIKOM Yogyakarta di Indonesia.</p>
            </div>
            <div>
                <h3 class="text-sm font-bold">Layanan &amp; Fitur</h3>
                <ul class="mt-4 space-y-3 text-sm text-neutral-500">
                    <li><a class="hover:text-brand" href="{{ route('peta') }}">Peta Digital Interaktif</a></li>
                    <li><a class="hover:text-brand" href="{{ route('peta') }}">Katalog &amp; Direktori Bisnis</a></li>
                    <li><a class="hover:text-brand" href="{{ route('forum') }}">Forum B2B (segera hadir)</a></li>
                    <li><a class="hover:text-brand" href="{{ route('register.alumni') }}">Pendaftaran Usaha Baru</a></li>
                    <li><a class="hover:text-brand" href="{{ route('peta') }}">Indeks Pertumbuhan Alumni</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-sm font-bold">Bantuan &amp; Regulasi</h3>
                <ul class="mt-4 space-y-3 text-sm text-neutral-500">
                    <li><a class="hover:text-brand" href="{{ route('bantuan') }}">Pedoman Verifikasi Profil</a></li>
                    <li><a class="hover:text-brand" href="{{ route('privasi') }}">Kebijakan Privasi</a></li>
                    <li><a class="hover:text-brand" href="{{ route('syarat') }}">Syarat &amp; Ketentuan</a></li>
                    <li><a class="hover:text-brand" href="{{ route('bantuan') }}">Pusat Bantuan &amp; FAQ</a></li>
                    <li><a class="hover:text-brand" href="mailto:{{ $k['email'] }}">Hubungi Tim Pengelola</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-sm font-bold">Sekretariat Alumni</h3>
                <address class="mt-4 text-sm not-italic leading-relaxed text-neutral-500">
                    {{ $k['alamat'] }}
                    <span class="mt-4 block">{{ $k['email'] }}</span>
                    <span class="block">{{ $k['telepon'] }}</span>
                </address>
            </div>
        </div>
        <div class="mt-12 flex flex-col gap-3 border-t border-neutral-200 pt-6 text-xs text-neutral-500 sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ now()->year }} AlumniMap Amikom. Dikelola oleh Direktorat Kemahasiswaan &amp; Alumni Universitas AMIKOM Yogyakarta.</p>
            <div class="flex gap-6">
                <a class="hover:text-brand" href="{{ route('privasi') }}">Privasi</a>
                <a class="hover:text-brand" href="{{ route('syarat') }}">Legalitas</a>
                <a class="hover:text-brand" href="{{ route('peta') }}">Peta Situs</a>
            </div>
        </div>
    </div>
</footer>
