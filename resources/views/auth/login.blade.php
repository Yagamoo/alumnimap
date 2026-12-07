<x-layouts.app title="Masuk" aktif="masuk">
<section class="mx-auto max-w-6xl px-5 pb-20 pt-12 sm:px-8">
    <div class="flex justify-center">
        <span class="pill"><span class="size-1.5 rounded-full bg-emerald-600"></span> Gerbang Masuk Tunggal Ekosistem Alumni <span class="text-neutral-300">|</span> <span class="font-semibold text-emerald-700">SSO Gateway v3.4</span></span>
    </div>

    <div class="mt-10 grid items-start gap-10 lg:grid-cols-[1fr_1.05fr] lg:gap-14">
        {{-- Panel kiri --}}
        <div>
            <h1 class="text-5xl font-extrabold leading-[1.05] tracking-tight sm:text-6xl">Satu Akses.<br><span class="text-brand">Ribuan Potensi.</span></h1>
            <p class="mt-5 max-w-md leading-relaxed text-neutral-500">Jelajahi, berjejaring, dan kembangkan bisnis bersama alumni Universitas AMIKOM Yogyakarta di peta digital terintegrasi.</p>

            <div class="card mt-8 space-y-6 p-6">
                @foreach ([
                    ['graduation', 'bg-purple-100 text-brand', 'Validasi NIM Otomatis', 'Sinkronisasi langsung dengan sistem DAK & Kemahasiswaan AMIKOM. Lencana alumni terverifikasi aktif seketika.'],
                    ['store', 'bg-emerald-200 text-emerald-800', 'Etalase B2B & Katalog', 'Akses langsung ke tender internal, kerja sama korporasi, dan etalase produk resmi alumni se-Indonesia.'],
                    ['shield-check', 'bg-neutral-100 text-neutral-800', 'Keamanan Transaksi Mandiri', 'Setiap pembayaran transaksi melalui gerbang resmi terjamin rekening bersama dan nota digital sah.'],
                ] as [$ikon, $kelas, $judul, $isi])
                    <div class="flex gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $kelas }}"><x-icon :name="$ikon" class="size-5" /></span>
                        <div>
                            <h2 class="font-bold">{{ $judul }}</h2>
                            <p class="mt-1 text-sm leading-relaxed text-neutral-500">{{ $isi }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex items-center justify-between gap-4 rounded-2xl bg-neutral-100/80 p-4">
                <div class="flex items-center gap-4">
                    <div class="flex -space-x-2" aria-hidden="true">
                        <span class="grid size-9 place-items-center rounded-full border-2 border-white bg-purple-100 text-[10px] font-extrabold text-brand">AM</span>
                        <span class="grid size-9 place-items-center rounded-full border-2 border-white bg-emerald-300 text-[10px] font-extrabold text-emerald-900">KT</span>
                        <span class="grid size-9 place-items-center rounded-full border-2 border-white bg-purple-100 text-[10px] font-extrabold text-brand">YK</span>
                    </div>
                    <div>
                        <p class="text-sm font-bold">{{ $stat['usaha_label'] }} Bisnis Alumni</p>
                        <p class="text-xs text-neutral-500">Tersebar di {{ $stat['provinsi'] }} Provinsi</p>
                    </div>
                </div>
                <span class="flex items-center gap-1 text-xs font-semibold text-emerald-700"><x-icon name="check-circle" class="size-4" /> Terdaftar</span>
            </div>
        </div>

        {{-- Form masuk --}}
        <div class="card p-7 sm:p-9" x-data="{ lihat: false }">
            <div class="flex items-start justify-between gap-4 border-b border-neutral-200/70 pb-6">
                <div>
                    <h2 class="text-3xl font-extrabold tracking-tight">Masuk Akun</h2>
                    <p class="mt-1.5 text-sm text-neutral-500">Akses portal direktori dan ekosistem bisnis alumni AMIKOM</p>
                </div>
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-purple-100 text-brand"><x-icon name="lock" class="size-5" /></span>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5" novalidate>
                @csrf

                @if (session('status'))
                    <p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</p>
                @endif

                <div>
                    <label for="login" class="label">NIM atau Email AMIKOM</label>
                    <div class="field">
                        <x-icon name="user" class="ikon" />
                        <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" autofocus required
                               placeholder="Contoh: 21.11.4567 atau nama@amikom.ac.id"
                               class="input @error('login') invalid @enderror" @error('login') aria-invalid="true" aria-describedby="galat-login" @enderror>
                    </div>
                    @error('login') <p id="galat-login" class="galat" role="alert">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password" class="label !mb-1.5">Kata Sandi</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-bold text-brand hover:underline">Lupa Kata Sandi?</a>
                    </div>
                    <div class="field">
                        <x-icon name="lock" class="ikon" />
                        <input id="password" name="password" :type="lihat ? 'text' : 'password'" type="password" autocomplete="current-password" required
                               placeholder="Masukkan kata sandi portal Anda" class="input pr-12 @error('password') invalid @enderror">
                        <button type="button" @click="lihat = !lihat" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-neutral-700" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                            <x-icon name="eye" class="size-[18px]" x-show="!lihat" />
                            <x-icon name="eye-off" class="size-[18px]" x-show="lihat" x-cloak />
                        </button>
                    </div>
                    @error('password') <p class="galat" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="flex cursor-pointer items-center gap-2.5 text-neutral-600">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-neutral-300 accent-brand" @checked(old('remember', true))>
                        Ingat sesi di perangkat ini
                    </label>
                    <span class="hidden items-center gap-1 text-xs font-semibold text-emerald-700 sm:flex"><x-icon name="lock" class="size-3.5" /> TLS 1.3 Terenkripsi</span>
                </div>

                <button type="submit" class="btn-primary w-full py-3.5 text-[15px]">Masuk ke AlumniMap <x-icon name="arrow-right" class="size-4" /></button>
            </form>

            <div class="my-6 flex items-center gap-4 text-xs font-medium text-neutral-500">
                <span class="h-px flex-1 bg-neutral-200"></span> Belum memiliki akun? <span class="h-px flex-1 bg-neutral-200"></span>
            </div>

            <a href="{{ route('register.alumni') }}" class="btn-soft w-full py-3.5 text-[15px]"><x-icon name="user-plus" class="size-[18px]" /> Daftar Akun Baru</a>
            <p class="mt-3 text-center text-xs text-neutral-500">Bukan alumni? <a href="{{ route('register.masyarakat') }}" class="font-bold text-brand hover:underline">Daftar sebagai masyarakat umum</a></p>

            <div class="mt-7 flex items-center justify-between gap-3 border-t border-neutral-200/70 pt-5 text-[11px] text-neutral-500">
                <span class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-emerald-600"></span> Sinkronisasi Terpadu SIM-DAK &amp; Kemahasiswaan</span>
                <span class="hidden sm:block">Enkripsi 256-Bit SHA End-to-End</span>
            </div>
        </div>
    </div>

    <div class="mt-16 grid gap-8 border-t border-neutral-200/70 pt-10 text-center sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['database', 'Data Resmi Kampus', 'Sinkron pangkalan data AMIKOM'],
            ['shield-check', 'Reputasi Terverifikasi', 'Rating & rekam jejak bebas bot'],
            ['wallet', 'Rekening Bersama Sah', 'Proteksi transaksi B2B alumni'],
            ['headset', 'Pusat Bantuan Alumni', 'Respon tiket 1×24 jam kerja'],
        ] as [$ikon, $judul, $isi])
            <div>
                <span class="mx-auto grid size-11 place-items-center rounded-full bg-neutral-100 text-brand"><x-icon :name="$ikon" class="size-5" /></span>
                <p class="mt-3 text-sm font-bold">{{ $judul }}</p>
                <p class="mt-1 text-xs text-neutral-500">{{ $isi }}</p>
            </div>
        @endforeach
    </div>
</section>
</x-layouts.app>
