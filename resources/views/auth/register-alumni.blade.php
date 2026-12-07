@php
    $langkah = fn (int $n) => "Langkah $n dari 3";
@endphp
<x-layouts.app title="Pendaftaran Alumni" aktif="masuk">
<section class="mx-auto max-w-5xl px-5 pb-16 pt-10 sm:px-8">
    <div class="card p-6 sm:p-12">
        <x-tab-daftar aktif="alumni" />

        <div class="mt-8 inline-flex items-center gap-2.5 rounded-full bg-neutral-100 px-3.5 py-1.5 text-[11px] font-bold">
            <span class="grid size-5 place-items-center rounded-full bg-brand text-white"><x-icon name="graduation" class="size-3" /></span>
            <span class="text-brand">ALUMNIMAP AMIKOM ECOSYSTEM</span>
            <span class="size-1 rounded-full bg-emerald-600"></span>
            <span class="font-medium text-emerald-700">DAK Integrated Gateway</span>
        </div>

        <div class="mt-5 flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-xl">
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Pendaftaran Akun Alumni &amp; Usaha</h1>
                <p class="mt-3 leading-relaxed text-neutral-500">Lengkapi data akademik dan berkas ijazah untuk integrasi sistem kemahasiswaan &amp; DAK AMIKOM secara aman dan terverifikasi.</p>
            </div>
            <div class="rounded-xl bg-neutral-50 px-5 py-3.5 text-sm">
                <p class="text-neutral-500">Sudah memiliki akun terdaftar?</p>
                <a href="{{ route('login') }}" class="mt-0.5 inline-flex items-center gap-1.5 font-bold text-brand hover:underline">Masuk di sini <x-icon name="arrow-right" class="size-4" /></a>
            </div>
        </div>

        @if ($errors->any())
            <div class="mt-8 flex gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                <x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                <p>Pendaftaran belum dapat dikirim. Periksa {{ $errors->count() }} isian yang ditandai di bawah, lalu kirim ulang (termasuk memilih ulang berkas ijazah).</p>
            </div>
        @endif

        <form method="POST" action="{{ route('register.alumni.store') }}" enctype="multipart/form-data" class="mt-10 space-y-14" novalidate>
            @csrf

            {{-- 1. AKUN --}}
            <section x-data="kataSandi">
                <header class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="grid size-9 place-items-center rounded-lg bg-purple-100 text-brand"><x-icon name="id-card" class="size-[18px]" /></span>
                        <div>
                            <h2 class="text-lg font-extrabold">1. Informasi Akun &amp; Kredensial</h2>
                            <p class="text-xs text-neutral-500">Identitas utama untuk korespondensi portal AlumniMap</p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-semibold text-emerald-800">{{ $langkah(1) }}</span>
                </header>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <div class="flex items-baseline justify-between"><label for="nama_lengkap" class="label">Nama Lengkap (beserta gelar jika ada) <span class="text-red-600">*</span></label></div>
                        <div class="field">
                            <x-icon name="user" class="ikon" />
                            <input id="nama_lengkap" name="nama_lengkap" type="text" value="{{ old('nama_lengkap') }}" required autocomplete="name"
                                   placeholder="Contoh: Budi Santoso, S.Kom., M.Cs." class="input @error('nama_lengkap') invalid @enderror">
                        </div>
                        <p class="hint">Sesuai ijazah</p>
                        @error('nama_lengkap') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="label">Email Aktif <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="at-sign" class="ikon" />
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                                   placeholder="budi.santoso@students.amikom.ac.id" class="input @error('email') invalid @enderror">
                        </div>
                        <p class="hint">@amikom.ac.id atau email pribadi</p>
                        @error('email') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-5">
                    <label for="no_wa" class="label">Nomor WhatsApp Aktif <span class="text-red-600">*</span></label>
                    <div class="flex">
                        <span class="flex items-center rounded-l-xl border border-r-0 border-neutral-200 bg-neutral-200/60 px-4 text-xs font-semibold leading-tight text-neutral-700">+62<br>(ID)</span>
                        <input id="no_wa" name="no_wa" type="tel" inputmode="tel" value="{{ old('no_wa') ? preg_replace('/^62/', '', old('no_wa')) : '' }}" required autocomplete="tel-national"
                               placeholder="812-3456-7890" class="input rounded-l-none pl-4 @error('no_wa') invalid @enderror">
                    </div>
                    <p class="hint text-emerald-700">Untuk verifikasi instan &amp; jaringan usaha</p>
                    @error('no_wa') <p class="galat" role="alert">{{ $message }}</p> @enderror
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
            </section>

            {{-- 2. AKADEMIK --}}
            <section x-data="statusAlumni({ program: @js(old('program', '')), lulus: @js(old('tahun_lulus', '')) })">
                <header class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="grid size-9 place-items-center rounded-lg bg-purple-100 text-brand"><x-icon name="landmark" class="size-[18px]" /></span>
                        <div>
                            <h2 class="text-lg font-extrabold">2. Data Akademik Alumni AMIKOM</h2>
                            <p class="text-xs text-neutral-500">Sinkronisasi riwayat studi pada pangkalan data Kemahasiswaan</p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-neutral-100 px-3 py-1 text-[11px] font-semibold text-brand">{{ $langkah(2) }}</span>
                </header>

                <div class="mt-6 grid gap-5 md:grid-cols-5">
                    <div class="md:col-span-2">
                        <label for="nim" class="label">Nomor Induk Mahasiswa (NIM) <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="hash" class="ikon" />
                            <input id="nim" name="nim" type="text" value="{{ old('nim') }}" required inputmode="numeric" maxlength="10" placeholder="17.11.1402"
                                   class="input font-mono @error('nim') invalid @enderror">
                        </div>
                        <p class="hint">Gunakan titik pemisah sesuai kartu mahasiswa</p>
                        @error('nim') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-3">
                        <label for="program" class="label">Jenjang &amp; Program Studi <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="book-open" class="ikon" />
                            <select id="program" name="program" x-model="program" required class="input @error('program') invalid @enderror">
                                <option value="">Pilih jenjang & program studi</option>
                                @foreach ($program as $jenjang => $daftar)
                                    @foreach ($daftar as $prodi => $fakultas)
                                        <option value="{{ $jenjang }}|{{ $prodi }}" @selected(old('program') === $jenjang.'|'.$prodi)>{{ $jenjang }} - {{ $prodi }} ({{ $fakultas }})</option>
                                    @endforeach
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute right-3.5 left-auto top-1/2 size-4 -translate-y-1/2" />
                        </div>
                        <p class="hint">Pilih program studi tempat Anda menyelesaikan studi</p>
                        @error('program') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-5 grid gap-5 md:grid-cols-3">
                    <div>
                        <label for="tahun_masuk" class="label">Tahun Masuk / Angkatan <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="calendar" class="ikon" />
                            <select id="tahun_masuk" name="tahun_masuk" required class="input @error('tahun_masuk') invalid @enderror">
                                <option value="">Pilih tahun</option>
                                @foreach ($tahunMasuk as $t)
                                    <option value="{{ $t }}" @selected((string) old('tahun_masuk') === (string) $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute right-3.5 left-auto top-1/2 size-4 -translate-y-1/2" />
                        </div>
                        @error('tahun_masuk') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tahun_lulus" class="label">Tahun Wisuda / Kelulusan <span class="text-red-600">*</span></label>
                        <div class="field">
                            <x-icon name="graduation" class="ikon" />
                            <select id="tahun_lulus" name="tahun_lulus" x-model="lulus" required class="input @error('tahun_lulus') invalid @enderror">
                                <option value="">Pilih tahun</option>
                                @foreach ($tahunLulus as $t)
                                    <option value="{{ $t }}" @selected((string) old('tahun_lulus') === (string) $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute right-3.5 left-auto top-1/2 size-4 -translate-y-1/2" />
                        </div>
                        @error('tahun_lulus') <p class="galat" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <span class="label">Status Alumni</span>
                        <div class="flex items-center justify-between rounded-xl px-4 py-3 text-sm font-semibold transition-colors"
                             :class="aktif ? 'bg-emerald-100 text-emerald-900' : 'bg-neutral-100 text-neutral-500'" aria-live="polite">
                            <span class="flex items-center gap-2.5">
                                <span class="size-2 rounded-full" :class="aktif ? 'bg-emerald-600' : 'bg-neutral-400'"></span>
                                <span x-text="aktif ? 'Alumni Lulus ' + jenjang : 'Lengkapi data studi'"></span>
                            </span>
                            <span x-show="aktif" x-cloak class="rounded bg-white px-2 py-0.5 text-[10px] font-extrabold text-emerald-700">AKTIF</span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. BERKAS --}}
            <section x-data="unggahIjazah">
                <header class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="grid size-9 place-items-center rounded-lg bg-brand text-white"><x-icon name="shield-check" class="size-[18px]" /></span>
                        <div>
                            <h2 class="text-lg font-extrabold">3. Unggah Berkas Ijazah / SKL (Wajib)</h2>
                            <p class="text-xs text-neutral-500">Dokumen autentikasi keabsahan data alumni AMIKOM</p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-semibold text-emerald-800">{{ $langkah(3) }}</span>
                </header>

                <label class="mt-6 flex cursor-pointer flex-col items-center rounded-2xl border-2 border-dashed px-6 py-12 text-center transition focus-within:ring-4 focus-within:ring-purple-200/60"
                       :class="seret ? 'border-brand bg-purple-50' : 'border-purple-300 bg-neutral-50/60 hover:bg-purple-50/50'"
                       @dragover.prevent="seret = true" @dragleave.prevent="seret = false" @drop.prevent="lepas($event)">
                    <input x-ref="input" id="file_ijazah" type="file" name="file_ijazah" class="sr-only" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" @change="pilih($event.target.files[0])">
                    <span class="grid size-14 place-items-center rounded-2xl bg-white text-brand shadow-sm"><x-icon name="upload-cloud" class="size-7" /></span>
                    <span class="mt-4 text-base font-bold">Tarik &amp; Lepaskan Berkas Ijazah atau Klik untuk Memilih</span>
                    <span class="mt-1.5 max-w-md text-sm text-neutral-500">Unggah pindaian (scan) asli ijazah atau Surat Keterangan Lulus (SKL) resmi AMIKOM.</span>
                    <span class="mt-4 flex flex-wrap justify-center gap-2 text-[11px] font-medium">
                        <span class="rounded bg-neutral-200/70 px-2 py-1 text-neutral-600">Format: PDF, JPG, PNG</span>
                        <span class="rounded bg-neutral-200/70 px-2 py-1 text-neutral-600">Maksimal: 5 MB</span>
                        <span class="inline-flex items-center gap-1 rounded bg-emerald-100 px-2 py-1 text-emerald-800"><x-icon name="lock" class="size-3" /> Terenkripsi DAK</span>
                    </span>
                </label>

                <p x-show="galat" x-cloak x-text="galat" class="galat" role="alert"></p>
                @error('file_ijazah') <p class="galat" role="alert">{{ $message }}</p> @enderror

                <div x-show="berkas" x-cloak class="card mt-4 flex flex-wrap items-center justify-between gap-4 p-4">
                    <div class="flex min-w-0 items-center gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-red-50 text-red-500"><x-icon name="file-text" class="size-6" /></span>
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-bold">
                                <span class="truncate" x-text="berkas ? berkas.name : ''"></span>
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800"><x-icon name="check" class="size-3" /> <span x-text="ukuran"></span></span>
                            </p>
                            <p class="mt-0.5 flex items-center gap-1.5 text-xs font-medium text-emerald-700"><span class="size-1.5 rounded-full bg-emerald-600"></span> Siap diverifikasi tim DAK AMIKOM</p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <a :href="url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-100 px-3.5 py-2 text-xs font-semibold hover:bg-neutral-200"><x-icon name="eye" class="size-3.5" /> Lihat Preview</a>
                        <button type="button" @click="$refs.input.click()" class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-100 px-3.5 py-2 text-xs font-semibold hover:bg-neutral-200"><x-icon name="refresh" class="size-3.5" /> Ganti File</button>
                    </div>
                </div>

                <div class="mt-5 flex gap-3 rounded-xl bg-neutral-100/80 p-4 text-xs leading-relaxed text-neutral-600">
                    <x-icon name="shield-check" class="mt-0.5 size-4 shrink-0 text-brand" />
                    <p><strong class="text-neutral-900">Kebijakan Privasi &amp; Keamanan Berkas:</strong> Berkas ijazah hanya digunakan untuk verifikasi keabsahan data alumni oleh Direktorat Kemahasiswaan &amp; Alumni (DAK) Universitas AMIKOM Yogyakarta dan terlindungi sistem enkripsi berlapis. Dokumen tidak akan dipublikasikan ke publik.</p>
                </div>

                <label class="mt-6 flex cursor-pointer items-start gap-3 rounded-xl bg-neutral-100/80 p-4 text-xs leading-relaxed text-neutral-700">
                    <input type="checkbox" name="setuju" value="1" required class="mt-0.5 size-4 shrink-0 rounded accent-brand" @checked(old('setuju'))>
                    <span>Saya menyatakan dengan sesungguhnya bahwa data diri, riwayat akademik, dan berkas ijazah yang saya lampirkan adalah benar dan sah milik saya pribadi. Saya menyetujui <a href="{{ route('syarat') }}" class="font-bold text-brand hover:underline">Syarat &amp; Ketentuan</a> serta <a href="{{ route('privasi') }}" class="font-bold text-brand hover:underline">Kebijakan Privasi</a> AlumniMap AMIKOM.</span>
                </label>
                @error('setuju') <p class="galat" role="alert">{{ $message }}</p> @enderror

                <button type="submit" class="btn-primary mt-8 w-full py-4 text-[15px]"><x-icon name="send" class="size-[18px]" /> Kirim Pendaftaran &amp; Verifikasi Ijazah</button>
                <p class="mt-4 flex flex-wrap items-center justify-center gap-1.5 text-center text-xs text-neutral-600">
                    <x-icon name="check-circle" class="size-4 text-emerald-600" />
                    <span class="font-semibold text-emerald-700">Standar Layanan Verifikasi (SLA):</span>
                    Maksimal <strong>1×24 jam kerja</strong> oleh petugas DAK AMIKOM. Notifikasi status akan dikirim via WhatsApp &amp; Email terdaftar.
                </p>
            </section>
        </form>
    </div>

    <div class="mt-5 grid gap-4 md:grid-cols-3">
        @foreach ([
            ['network', $stat['alumni_label'].' Alumni', 'Tersebar di '.$stat['provinsi'].' Provinsi & Global'],
            ['check-circle', '100% Validated DAK', 'Kredensial resmi terakreditasi'],
            ['store', 'Jaringan Karir & Bisnis', 'Akses kolaborasi kemitraan'],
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
