@extends('layouts.app')

@section('title', 'Pendaftaran Alumni')

@php $tahunIni = (int) date('Y'); @endphp

@section('content')
    <section class="relative overflow-hidden bg-gradient-to-b from-purple-50/60 via-white to-white">
        <div class="pointer-events-none absolute -right-40 top-1/3 -z-0 size-[420px] rounded-full bg-emerald-100/50 blur-3xl"></div>

        <div class="relative mx-auto max-w-5xl px-4 pb-20 pt-10 sm:px-6 lg:px-8">
            <div class="mb-6 flex justify-center">
                @include('auth.partials.pilih-tipe', ['aktif' => 'alumni'])
            </div>

            <div class="rounded-[28px] border border-slate-100 bg-white p-6 shadow-xl shadow-purple-900/5 sm:p-12">
                {{-- Kepala --}}
                <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                    <div class="max-w-xl">
                        <span class="inline-flex items-center gap-2 rounded-full bg-purple-50 px-3 py-1 text-[11px] font-semibold">
                            <span class="grid size-4 place-items-center rounded-full bg-purple-900 text-white"><x-icon name="graduation-cap" class="size-2.5" /></span>
                            <span class="uppercase tracking-wide text-purple-900">AlumniMap AMIKOM</span>
                            <span class="size-1 rounded-full bg-emerald-600"></span>
                            <span class="text-emerald-700">Diperiksa admin DAK</span>
                        </span>
                        <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-[40px] sm:leading-tight">Pendaftaran Akun Alumni &amp; Usaha</h1>
                        <p class="mt-3 text-[17px] leading-relaxed text-slate-500">
                            Isi data akademik dan unggah ijazah atau SKL. Berkas diperiksa manual oleh admin DAK sebelum Anda bisa mendaftarkan usaha.
                        </p>
                    </div>
                    <div class="shrink-0 rounded-2xl bg-slate-50 px-4 py-3 text-right">
                        <p class="text-xs text-slate-500">Sudah memiliki akun terdaftar?</p>
                        <a href="{{ route('login') }}" class="mt-0.5 inline-flex items-center gap-1 text-base font-semibold text-purple-900 hover:text-purple-700">
                            Masuk di sini <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mt-8 flex gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        <x-icon name="info" class="mt-0.5 size-5 shrink-0" />
                        <div>
                            <p class="font-semibold">Ada {{ $errors->count() }} isian yang perlu diperbaiki.</p>
                            @if (! $errors->has('ijazah'))
                                <p class="mt-0.5 text-red-600">Demi keamanan, berkas ijazah perlu dipilih ulang.</p>
                            @endif
                        </div>
                    </div>
                @endif

            <form method="POST" action="{{ route('register.alumni.store') }}" enctype="multipart/form-data" class="mt-10" novalidate
                  x-data="formDaftar" @input="tunda" @change="tunda" @drop="tunda">
                @csrf

                    {{-- 1. Akun --}}
                    @include('auth.partials.section-head', [
                        'ikon' => 'clipboard', 'judul' => '1. Informasi Akun & Kredensial',
                        'sub' => 'Identitas utama untuk korespondensi portal AlumniMap', 'langkah' => 'Langkah 1 dari 3',
                    ])
                    <div class="mt-6 grid gap-5 md:grid-cols-2">
                        <x-form.input name="nama_lengkap" label="Nama Lengkap (beserta gelar jika ada)" icon="user" required
                                      hint="Sesuai ijazah" placeholder="Contoh: Budi Santoso, S.Kom., M.Cs." autocomplete="name" />
                        <x-form.input name="email" type="email" label="Email Aktif" icon="at-sign" required
                                      hint="@amikom.ac.id / Pribadi" placeholder="budi.santoso@students.amikom.ac.id" autocomplete="email" />
                    </div>

                    <div class="mt-5">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label for="no_wa" class="text-sm font-semibold text-slate-800">Nomor WhatsApp Aktif <span class="text-red-600">*</span></label>
                            <span class="flex items-center gap-1 text-xs text-emerald-700"><span class="size-1.5 rounded-full bg-emerald-600"></span> Untuk pemberitahuan status akun</span>
                        </div>
                        <div @class(['flex overflow-hidden rounded-xl border bg-slate-100 transition focus-within:border-purple-400 focus-within:bg-white focus-within:ring-4 focus-within:ring-purple-100', 'border-red-300' => $errors->has('no_wa'), 'border-transparent' => ! $errors->has('no_wa')])>
                            <span class="flex items-center border-r border-slate-200 bg-slate-200/60 px-4 text-sm font-medium leading-tight text-slate-600">+62<br class="hidden sm:block"><span class="hidden text-xs sm:inline">(ID)</span></span>
                            <input id="no_wa" name="no_wa" type="tel" inputmode="tel" required autocomplete="tel-national"
                                   value="{{ preg_replace('/^\+?62[\s-]*/', '', (string) old('no_wa')) }}" placeholder="812-3456-7890"
                                   class="w-full border-0 bg-transparent px-4 py-3.5 text-[15px] text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-0">
                        </div>
                        <x-form.error name="no_wa" />
                    </div>

                    <div class="mt-5">
                        @include('auth.partials.password-fields')
                    </div>

                    {{-- 2. Akademik --}}
                    <div class="mt-14" x-data="akademik(@js(old('program_studi', '')), @js((string) old('tahun_lulus', '')))">
                        @include('auth.partials.section-head', [
                            'ikon' => 'landmark', 'judul' => '2. Data Akademik Alumni AMIKOM',
                            'sub' => 'Isi sesuai yang tertulis di ijazah', 'langkah' => 'Langkah 2 dari 3', 'warnaLangkah' => 'purple',
                        ])

                        <div class="mt-6 grid gap-5 md:grid-cols-3">
                            <div>
                                <x-form.input name="nim" label="Nomor Induk Mahasiswa (NIM)" icon="id-card" required
                                              placeholder="17.11.1402" help="Gunakan titik pemisah sesuai kartu mahasiswa" class="font-mono tracking-wide" />
                            </div>

                            <div class="md:col-span-2">
                                <label for="program_studi" class="mb-2 block text-sm font-semibold text-slate-800">Jenjang &amp; Program Studi <span class="text-red-600">*</span></label>
                                <div class="relative">
                                    <x-icon name="book-open" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
                                    <select id="program_studi" name="program_studi" x-model="prodi" required
                                            @class(['w-full appearance-none rounded-xl border bg-slate-100 py-3.5 pl-12 pr-10 text-[15px] text-slate-900 transition focus:border-purple-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-100', 'border-red-300' => $errors->has('program_studi'), 'border-transparent' => ! $errors->has('program_studi')])>
                                        <option value="">Pilih jenjang &amp; program studi</option>
                                        @foreach (config('amikom.program_studi') as $jenjang => $daftar)
                                            <optgroup label="{{ $jenjang }}">
                                                @foreach ($daftar as $prodi => $fakultas)
                                                    <option value="{{ $jenjang }}|{{ $prodi }}">{{ $jenjang }} - {{ $prodi }} ({{ $fakultas }})</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    <x-icon name="chevron-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500">Pilih program studi tempat Anda menyelesaikan studi</p>
                                <x-form.error name="program_studi" />
                            </div>

                            @foreach (['tahun_masuk' => ['Tahun Masuk / Angkatan', 'calendar'], 'tahun_lulus' => ['Tahun Wisuda / Kelulusan', 'award']] as $field => [$label, $ikon])
                                <div>
                                    <label for="{{ $field }}" class="mb-2 block text-sm font-semibold text-slate-800">{{ $label }} <span class="text-red-600">*</span></label>
                                    <div class="relative">
                                        <x-icon :name="$ikon" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
                                        <select id="{{ $field }}" name="{{ $field }}" required @if ($field === 'tahun_lulus') x-model="lulus" @endif
                                                @class(['w-full appearance-none rounded-xl border bg-slate-100 py-3.5 pl-12 pr-10 text-[15px] text-slate-900 transition focus:border-purple-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-100', 'border-red-300' => $errors->has($field), 'border-transparent' => ! $errors->has($field)])>
                                            <option value="">Pilih tahun</option>
                                            @for ($t = $tahunIni; $t >= 1994; $t--)
                                                <option value="{{ $t }}" @selected((string) old($field) === (string) $t)>{{ $t }}</option>
                                            @endfor
                                        </select>
                                        <x-icon name="chevron-down" class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 text-slate-500" />
                                    </div>
                                    <x-form.error :name="$field" />
                                </div>
                            @endforeach

                            <div>
                                <span class="mb-2 block text-sm font-semibold text-slate-800">Status Alumni</span>
                                <div class="flex items-center justify-between rounded-xl px-4 py-3.5 text-[15px] transition"
                                     :class="lengkap ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' : 'bg-slate-100 text-slate-500'">
                                    <span class="flex items-center gap-2.5">
                                        <span class="size-2.5 rounded-full" :class="lengkap ? 'bg-emerald-600' : 'bg-slate-300'"></span>
                                        <span x-text="status">Lengkapi data akademik</span>
                                    </span>
                                    <span x-show="lengkap" x-cloak class="rounded bg-white px-2 py-0.5 text-[10px] font-bold text-emerald-700">TERISI</span>
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500">Terisi otomatis dari jenjang &amp; tahun lulus</p>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Berkas ijazah --}}
                    <div class="mt-14" x-data="ijazahUpload">
                        @include('auth.partials.section-head', [
                            'ikon' => 'shield-check', 'judul' => '3. Unggah Berkas Ijazah / SKL (Wajib)',
                            'sub' => 'Dokumen autentikasi keabsahan data alumni AMIKOM', 'langkah' => 'Langkah 3 dari 3', 'solid' => true,
                        ])

                        <input x-ref="input" id="ijazah" name="ijazah" aria-label="Berkas ijazah atau SKL" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                               class="sr-only" @change="change" required>
                        <noscript><style>#ijazah { position: static; width: auto; height: auto; margin-top: 1.5rem; clip-path: none; }</style></noscript>

                        <div x-show="!file" role="button" tabindex="0" @click="pick" @keydown.enter.prevent="pick" @keydown.space.prevent="pick"
                             @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop"
                             :class="dragging ? 'border-purple-600 bg-purple-50' : 'border-purple-300 bg-slate-50/60 hover:bg-purple-50/40'"
                             @class(['mt-6 cursor-pointer rounded-2xl border-2 border-dashed px-6 py-12 text-center transition focus:outline-none focus:ring-4 focus:ring-purple-100', '!border-red-300' => $errors->has('ijazah')])>
                            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-white text-purple-900 shadow-sm ring-1 ring-slate-100">
                                <x-icon name="upload-cloud" class="size-7" />
                            </span>
                            <p class="mt-5 text-lg font-semibold text-slate-900">Tarik &amp; Lepaskan Berkas Ijazah atau Klik untuk Memilih</p>
                            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Unggah pindaian (scan) asli Ijazah atau Surat Keterangan Lulus (SKL) resmi AMIKOM.</p>
                            <div class="mt-4 flex flex-wrap justify-center gap-2 text-[11px] font-medium">
                                <span class="rounded-md bg-slate-200/70 px-2 py-1 text-slate-600">Format: PDF, JPG, PNG</span>
                                <span class="rounded-md bg-slate-200/70 px-2 py-1 text-slate-600">Maksimal: 2 MB</span>
                            </div>
                        </div>

                        {{-- Berkas terpilih --}}
                        <div x-show="file" x-cloak class="mt-6 flex flex-col gap-4 rounded-2xl border border-slate-100 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-4">
                                <span class="grid size-12 shrink-0 place-items-center rounded-xl" :class="isPdf ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-600'">
                                    <x-icon name="file-text" class="size-6" />
                                </span>
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-2">
                                        <span class="truncate text-base font-medium text-slate-900" x-text="file?.name"></span>
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                            <x-icon name="circle-check" class="size-3" /> <span x-text="size"></span>
                                        </span>
                                    </p>
                                    <p class="mt-0.5 flex items-center gap-1.5 text-sm text-emerald-700">
                                        <span class="size-1.5 rounded-full bg-emerald-600"></span> Siap diverifikasi tim DAK AMIKOM
                                    </p>
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-2">
                                <a :href="url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">
                                    <x-icon name="eye" class="size-4" /> Lihat Berkas
                                </a>
                                <button type="button" @click="pick" class="inline-flex items-center gap-1.5 rounded-lg bg-purple-50 px-3 py-2 text-sm font-medium text-purple-900 hover:bg-purple-100">
                                    <x-icon name="refresh" class="size-4" /> Ganti Berkas
                                </button>
                            </div>
                        </div>

                        <p x-show="error" x-cloak x-text="error" class="mt-2 text-xs font-medium text-red-600"></p>
                        <x-form.error name="ijazah" />

                        <div class="mt-6 flex gap-3 rounded-2xl bg-slate-100/80 px-5 py-4 text-sm leading-relaxed text-slate-600">
                            <x-icon name="shield-check" class="mt-0.5 size-5 shrink-0 text-purple-800" />
                            <p><span class="font-semibold text-slate-900">Kebijakan Privasi &amp; Keamanan Berkas:</span>
                                Berkas ijazah dienkripsi (AES-256) dan hanya bisa dibuka admin. Berkas dipakai untuk memeriksa data alumni dan tidak ditampilkan ke publik.</p>
                        </div>
                    </div>

                    {{-- Persetujuan --}}
                    <div class="mt-10">
                        <label @class(['flex cursor-pointer gap-3 rounded-2xl bg-slate-100/80 px-5 py-4 text-sm leading-relaxed text-slate-600', 'ring-1 ring-red-300' => $errors->has('setuju')])>
                            <input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required class="mt-0.5 size-4.5 shrink-0 rounded accent-purple-900">
                            <span>Saya menyatakan dengan sesungguhnya bahwa data diri, riwayat akademik, dan berkas ijazah yang saya lampirkan adalah benar dan sah milik saya pribadi. Saya menyetujui
                                <a href="{{ route('syarat') }}" target="_blank" rel="noopener" class="font-semibold text-purple-900 underline-offset-2 hover:underline">Syarat &amp; Ketentuan</a> serta
                                <a href="{{ route('privasi') }}" target="_blank" rel="noopener" class="font-semibold text-purple-900 underline-offset-2 hover:underline">Kebijakan Privasi</a> AlumniMap AMIKOM.</span>
                        </label>
                        <x-form.error name="setuju" />
                    </div>

                    <div class="mt-10">
                        <button type="submit" :disabled="!bisaKirim" class="flex w-full items-center justify-center gap-3 rounded-xl bg-purple-900 py-4 text-lg font-semibold text-white shadow-lg shadow-purple-900/25 transition hover:bg-purple-800 focus:outline-none focus:ring-4 focus:ring-purple-200 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500 disabled:shadow-none">
                            <x-icon name="send" class="size-5" /> Kirim Pendaftaran &amp; Verifikasi Ijazah
                        </button>
                        <p x-show="!bisaKirim" x-cloak role="status" class="mt-2 text-center text-xs text-slate-500"><span x-show="!emailSalah">Lengkapi semua isian wajib dan unggah ijazah untuk mengaktifkan tombol.</span><span x-show="emailSalah">Periksa lagi format email Anda.</span></p>
                        <p class="mt-4 flex flex-wrap items-center justify-center gap-1.5 text-center text-sm text-slate-600">
                            <x-icon name="circle-check" class="size-4 text-emerald-700" />
                            Admin DAK akan memeriksa berkas Anda. Notifikasi status akan dikirim via WhatsApp.
                        </p>
                    </div>
                </form>
            </div>

            @include('auth.partials.stat-bawah')
        </div>
    </section>
@endsection
