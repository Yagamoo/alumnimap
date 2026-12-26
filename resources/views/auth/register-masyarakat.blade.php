@extends('layouts.app')

@section('title', 'Pendaftaran Masyarakat Umum')

@section('content')
    <section class="relative overflow-hidden bg-gradient-to-b from-purple-50/60 via-white to-white">
        <div class="pointer-events-none absolute -right-40 top-1/3 size-[420px] rounded-full bg-emerald-100/50 blur-3xl"></div>

        <div class="relative mx-auto max-w-5xl px-4 pb-20 pt-10 sm:px-6 lg:px-8">
            <div class="mb-6 flex justify-center">
                @include('auth.partials.pilih-tipe', ['aktif' => 'masyarakat'])
            </div>

            <div class="rounded-[28px] border border-slate-100 bg-white p-6 shadow-xl shadow-purple-900/5 sm:p-12">
                <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                    <div class="max-w-xl">
                        <span class="inline-flex items-center gap-2 rounded-full bg-purple-50 px-3 py-1 text-[11px] font-semibold">
                            <span class="grid size-4 place-items-center rounded-full bg-purple-900 text-white"><x-icon name="users" class="size-2.5" /></span>
                            <span class="uppercase tracking-wide text-purple-900">AlumniMap AMIKOM</span>
                            <span class="size-1 rounded-full bg-emerald-600"></span>
                            <span class="text-emerald-700">Akses Publik</span>
                        </span>
                        <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-[40px] sm:leading-tight">Pendaftaran Akun Masyarakat Umum</h1>
                        <p class="mt-3 text-[17px] leading-relaxed text-slate-500">
                            Buat akun untuk memberi ulasan dan membeli produk dari usaha milik alumni AMIKOM.
                        </p>
                    </div>
                    <div class="shrink-0 rounded-2xl bg-slate-50 px-4 py-3 text-right">
                        <p class="text-xs text-slate-500">Sudah memiliki akun terdaftar?</p>
                        <a href="{{ route('login') }}" class="mt-0.5 inline-flex items-center gap-1 text-base font-semibold text-purple-900 hover:text-purple-700">
                            Masuk di sini <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                </div>

                <div class="mt-8 flex gap-3 rounded-2xl border border-purple-100 bg-purple-50/50 px-4 py-3 text-sm text-purple-900">
                    <x-icon name="info" class="mt-0.5 size-5 shrink-0" />
                    <p>Anda alumni AMIKOM? <a href="{{ route('register.alumni') }}" class="font-semibold underline underline-offset-2">Daftar sebagai alumni</a> agar bisa mendaftarkan usaha dan mendapat lencana terverifikasi.</p>
                </div>

                <form method="POST" action="{{ route('register.masyarakat.store') }}" class="mt-10" novalidate
                    x-data="{ bisaKirim: false, cek() { this.bisaKirim = [...this.$root.elements].every(el => el.validity.valid) } }"
                    x-init="setTimeout(() => cek())"
                    @input="setTimeout(() => cek())"
                    @change="setTimeout(() => cek())">                    @csrf

                    {{-- 1. Data diri --}}
                    @include('auth.partials.section-head', [
                        'ikon' => 'user', 'judul' => '1. Data Diri',
                        'sub' => 'Identitas untuk ulasan dan transaksi di AlumniMap', 'langkah' => 'Langkah 1 dari 2',
                    ])
                    <div class="mt-6 grid gap-5 md:grid-cols-2">
                        <x-form.input name="nama" label="Nama Lengkap" icon="user" required placeholder="Contoh: Siti Rahmawati" autocomplete="name" />

                        <div>
                            <label for="no_telp" class="mb-2 block text-sm font-semibold text-slate-800">Nomor Telepon / WhatsApp <span class="text-red-500">*</span></label>
                            <div @class(['flex overflow-hidden rounded-xl border bg-slate-100 transition focus-within:border-purple-400 focus-within:bg-white focus-within:ring-4 focus-within:ring-purple-100', 'border-red-300' => $errors->has('no_telp'), 'border-transparent' => ! $errors->has('no_telp')])>
                                <span class="flex items-center border-r border-slate-200 bg-slate-200/60 px-4 text-sm font-medium text-slate-600">+62</span>
                                <input id="no_telp" name="no_telp" type="tel" inputmode="tel" required autocomplete="tel-national"
                                       value="{{ old('no_telp') ? preg_replace('/^62/', '', old('no_telp')) : '' }}" placeholder="812-3456-7890"
                                       class="w-full border-0 bg-transparent px-4 py-3.5 text-[15px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0">
                            </div>
                            <x-form.error name="no_telp" />
                        </div>
                    </div>

                    <fieldset class="mt-5">
                        <legend class="mb-2 text-sm font-semibold text-slate-800">Jenis Kelamin <span class="text-red-500">*</span></legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $nilai => $label)
                                <label class="group flex cursor-pointer items-center gap-3 rounded-xl border border-transparent bg-slate-100 px-4 py-3.5 text-[15px] text-slate-700 transition has-[:checked]:border-purple-400 has-[:checked]:bg-purple-50 has-[:checked]:text-purple-900">
                                    <input type="radio" name="gender" value="{{ $nilai }}" @checked(old('gender') === $nilai) required class="size-4 accent-purple-900">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <x-form.error name="gender" />
                    </fieldset>

                    {{-- 2. Akun --}}
                    <div class="mt-14">
                        @include('auth.partials.section-head', [
                            'ikon' => 'lock', 'judul' => '2. Informasi Akun & Kredensial',
                            'sub' => 'Email dan kata sandi untuk masuk ke AlumniMap', 'langkah' => 'Langkah 2 dari 2', 'warnaLangkah' => 'purple',
                        ])
                        <div class="mt-6">
                            <x-form.input name="email" type="email" label="Email Aktif" icon="at-sign" required hint="Dipakai untuk masuk"
                                          placeholder="nama@email.com" autocomplete="email" />
                        </div>
                        <div class="mt-5">
                            @include('auth.partials.password-fields')
                        </div>
                    </div>

                    <div class="mt-10">
                        <label @class(['flex cursor-pointer gap-3 rounded-2xl bg-slate-100/80 px-5 py-4 text-sm leading-relaxed text-slate-600', 'ring-1 ring-red-300' => $errors->has('setuju')])>
                            <input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required class="mt-0.5 size-4.5 shrink-0 rounded accent-purple-900">
                            <span>Saya menyatakan data yang saya isi adalah benar dan menyetujui
                                <a href="{{ route('syarat') }}" target="_blank" rel="noopener" class="font-semibold text-purple-900 underline-offset-2 hover:underline">Syarat &amp; Ketentuan</a> serta
                                <a href="{{ route('privasi') }}" target="_blank" rel="noopener" class="font-semibold text-purple-900 underline-offset-2 hover:underline">Kebijakan Privasi</a> AlumniMap AMIKOM.</span>
                        </label>
                        <x-form.error name="setuju" />
                    </div>

                    <div class="mt-10">
                        <button type="submit" disabled :disabled="!bisaKirim" class="flex w-full items-center justify-center gap-3 rounded-xl bg-purple-900 py-4 text-lg font-semibold text-white shadow-lg shadow-purple-900/25 transition hover:bg-purple-800 focus:outline-none focus:ring-4 focus:ring-purple-200 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500 disabled:shadow-none">
                            <x-icon name="user-plus" class="size-5" /> Buat Akun Masyarakat
                        </button>
                        <p x-show="!bisaKirim" class="mt-2 text-center text-xs text-slate-500">Lengkapi semua isian wajib untuk mengaktifkan tombol.</p>
                        <p class="mt-4 flex items-center justify-center gap-1.5 text-center text-sm text-slate-600">
                            <x-icon name="circle-check" class="size-4 text-emerald-700" />
                            Akun langsung aktif tanpa verifikasi berkas.
                        </p>
                    </div>
                </form>
            </div>

            @include('auth.partials.stat-bawah')
        </div>
    </section>
@endsection
