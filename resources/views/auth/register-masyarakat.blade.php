<x-layouts.app title="Pendaftaran Masyarakat" aktif="masuk">
<section class="mx-auto max-w-5xl px-5 pb-16 pt-10 sm:px-8">
    <div class="card p-6 sm:p-12">
        <x-tab-daftar aktif="masyarakat" />

        <div class="mt-8 inline-flex items-center gap-2.5 rounded-full bg-neutral-100 px-3.5 py-1.5 text-[11px] font-bold">
            <span class="grid size-5 place-items-center rounded-full bg-brand text-white"><x-icon name="users" class="size-3" /></span>
            <span class="text-brand">ALUMNIMAP AMIKOM ECOSYSTEM</span>
            <span class="size-1 rounded-full bg-emerald-600"></span>
            <span class="font-medium text-emerald-700">Akun Masyarakat Umum</span>
        </div>

        <div class="mt-5 flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-xl">
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Pendaftaran Akun Masyarakat</h1>
                <p class="mt-3 leading-relaxed text-neutral-500">Temukan, ulas, dan beli produk atau jasa dari usaha milik alumni AMIKOM. Tanpa verifikasi ijazah, akun langsung aktif.</p>
            </div>
            <div class="rounded-xl bg-neutral-50 px-5 py-3.5 text-sm">
                <p class="text-neutral-500">Sudah memiliki akun terdaftar?</p>
                <a href="{{ route('login') }}" class="mt-0.5 inline-flex items-center gap-1.5 font-bold text-brand hover:underline">Masuk di sini <x-icon name="arrow-right" class="size-4" /></a>
            </div>
        </div>

        @if ($errors->any())
            <div class="mt-8 flex gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                <p>Pendaftaran belum dapat dikirim. Periksa {{ $errors->count() }} isian yang ditandai di bawah.</p>
            </div>
        @endif

        <form method="POST" action="{{ route('register.masyarakat.store') }}" class="mt-10" novalidate>
            @csrf
            <section x-data="kataSandi">
                <header class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="grid size-9 place-items-center rounded-lg bg-purple-100 text-brand"><x-icon name="id-card" class="size-[18px]" /></span>
                        <div>
                            <h2 class="text-lg font-extrabold">Informasi Akun &amp; Kredensial</h2>
                            <p class="text-xs text-neutral-500">Identitas dasar untuk masuk dan bertransaksi di AlumniMap</p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-semibold text-emerald-800">Hanya 1 langkah</span>
                </header>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="nama" class="label">Nama Lengkap <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="user" class="ikon" />
                            <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required autocomplete="name" placeholder="Contoh: Budi Santoso"
                                   class="input @error('nama') invalid @enderror">
                        </div>
                        @error('nama') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="label">Email Aktif <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="at-sign" class="ikon" />
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="budi@gmail.com"
                                   class="input @error('email') invalid @enderror">
                        </div>
                        <p class="hint">Dipakai untuk masuk ke akun Anda</p>
                        @error('email') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="no_telp" class="label">Nomor Telepon <span class="font-normal text-neutral-400">(opsional)</span></label>
                        <div class="flex">
                            <span class="flex items-center rounded-l-xl border border-r-0 border-neutral-200 bg-neutral-200/60 px-4 text-xs font-semibold leading-tight text-neutral-700">+62<br>(ID)</span>
                            <input id="no_telp" name="no_telp" type="tel" inputmode="tel" value="{{ old('no_telp') ? preg_replace('/^62/', '', old('no_telp')) : '' }}" autocomplete="tel-national"
                                   placeholder="856-1234-5678" class="input rounded-l-none pl-4 @error('no_telp') invalid @enderror">
                        </div>
                        @error('no_telp') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <fieldset>
                        <legend class="label">Jenis Kelamin <span class="font-normal text-neutral-400">(opsional)</span></legend>
                        <div class="grid grid-cols-2 gap-3">
                            @foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $nilai => $teks)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-neutral-200 bg-neutral-100/70 px-4 py-3 text-sm font-medium has-[:checked]:border-brand has-[:checked]:bg-purple-50 has-[:checked]:text-brand has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-purple-200/60">
                                    <input type="radio" name="gender" value="{{ $nilai }}" class="size-4 accent-brand" @checked(old('gender') === $nilai)> {{ $teks }}
                                </label>
                            @endforeach
                        </div>
                        @error('gender') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </fieldset>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="label">Kata Sandi <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="lock" class="ikon" />
                            <input id="password" name="password" type="password" :type="lihat ? 'text' : 'password'" x-model="sandi" required autocomplete="new-password"
                                   placeholder="Minimal 8 karakter" class="input pr-12 @error('password') invalid @enderror">
                            <button type="button" @click="lihat = !lihat" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-neutral-700" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                                <x-icon name="eye" class="size-[18px]" x-show="!lihat" />
                                <x-icon name="eye-off" class="size-[18px]" x-show="lihat" x-cloak />
                            </button>
                        </div>
                        @error('password') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Konfirmasi Kata Sandi <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="refresh" class="ikon" />
                            <input id="password_confirmation" name="password_confirmation" type="password" :type="lihat2 ? 'text' : 'password'" x-model="konfirmasi" required autocomplete="new-password"
                                   placeholder="Ulangi kata sandi" class="input pr-12">
                            <button type="button" @click="lihat2 = !lihat2" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-neutral-700" :aria-label="lihat2 ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                                <x-icon name="eye" class="size-[18px]" x-show="!lihat2" />
                                <x-icon name="eye-off" class="size-[18px]" x-show="lihat2" x-cloak />
                            </button>
                        </div>
                        <p x-show="cocok" x-cloak class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-emerald-700"><x-icon name="check-circle" class="size-3.5" /> Kata sandi cocok dan terverifikasi</p>
                        <p x-show="beda" x-cloak class="galat">Kata sandi belum cocok.</p>
                    </div>
                </div>

                <div class="mt-3" aria-live="polite">
                    <div class="flex items-center justify-between text-[11px] font-medium text-neutral-500">
                        <span>Kekuatan Kata Sandi:</span>
                        <span :class="warna" class="font-bold" x-text="label"></span>
                    </div>
                    <div class="mt-1.5 grid grid-cols-4 gap-2">
                        <template x-for="i in 4" :key="i">
                            <span class="h-1.5 rounded-full transition-colors" :class="i <= skor ? (skor <= 1 ? 'bg-red-400' : skor === 2 ? 'bg-amber-400' : skor === 3 ? 'bg-emerald-400' : 'bg-emerald-700') : 'bg-neutral-200'"></span>
                        </template>
                    </div>
                    <p class="hint">Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka.</p>
                </div>

                <label class="mt-8 flex cursor-pointer items-start gap-3 rounded-xl bg-neutral-100/80 p-4 text-xs leading-relaxed text-neutral-700">
                    <input type="checkbox" name="setuju" value="1" required class="mt-0.5 size-4 shrink-0 rounded accent-brand" @checked(old('setuju'))>
                    <span>Saya menyetujui <a href="{{ route('syarat') }}" class="font-bold text-brand hover:underline">Syarat &amp; Ketentuan</a> serta <a href="{{ route('privasi') }}" class="font-bold text-brand hover:underline">Kebijakan Privasi</a> AlumniMap AMIKOM.</span>
                </label>
                @error('setuju') <p class="galat" role="alert">{{ $message }}</p> @enderror

                <button type="submit" class="btn-primary mt-8 w-full py-4 text-[15px]"><x-icon name="user-plus" class="size-[18px]" /> Buat Akun Masyarakat</button>
                <p class="mt-4 text-center text-xs text-neutral-500">Akun masyarakat langsung aktif tanpa verifikasi DAK. Anda alumni AMIKOM? <a href="{{ route('register.alumni') }}" class="font-bold text-brand hover:underline">Daftar sebagai alumni</a>.</p>
            </section>
        </form>
    </div>

    <div class="mt-5 grid gap-4 md:grid-cols-3">
        @foreach ([
            ['store', $stat['usaha_label'].' Usaha Alumni', 'Terpetakan di '.$stat['provinsi'].' provinsi'],
            ['star', 'Ulasan Terverifikasi', 'Rating dari pembeli sungguhan'],
            ['wallet', 'Transaksi Aman', 'Pembayaran melalui gerbang resmi'],
        ] as [$ikon, $judul, $isi])
            <div class="card flex items-center gap-4 p-5">
                <span class="grid size-11 place-items-center rounded-xl bg-neutral-100 text-brand"><x-icon :name="$ikon" class="size-5" /></span>
                <div>
                    <p class="font-extrabold">{{ $judul }}</p>
                    <p class="text-xs text-neutral-500">{{ $isi }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
</x-layouts.app>
