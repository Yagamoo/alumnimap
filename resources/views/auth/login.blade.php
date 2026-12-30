@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute -left-40 -top-32 size-[520px] rounded-full bg-purple-100/70 blur-3xl"></div>
            <div class="absolute -right-32 bottom-0 size-[460px] rounded-full bg-emerald-100/60 blur-3xl"></div>
        </div>

        <div class="mx-auto max-w-6xl px-4 pb-16 pt-12 sm:px-6 lg:px-8">
            <div class="flex justify-center">
                <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/80 px-4 py-1.5 text-xs font-medium text-slate-600 shadow-sm">
                    <span class="size-1.5 rounded-full bg-emerald-600"></span>
                    Masuk ke AlumniMap
                    <span class="text-slate-300">|</span>
                    <span class="font-semibold text-emerald-700">Satu akun untuk semua layanan</span>
                </span>
            </div>

            <div class="mt-10 grid items-start gap-10 lg:grid-cols-2 lg:gap-12">
                {{-- Kolom kiri --}}
                <div class="order-2 lg:order-1 lg:pt-4">
                    <h1 class="text-4xl font-extrabold leading-[1.05] tracking-tight text-slate-900 sm:text-5xl">
                        Satu Akun.<br><span class="text-purple-800">Satu Peta Usaha Alumni.</span>
                    </h1>
                    <p class="mt-4 max-w-md text-[17px] leading-relaxed text-slate-500">
                        Temukan usaha milik alumni Universitas AMIKOM Yogyakarta, beli produknya, atau kelola usaha Anda sendiri.
                    </p>

                    @php
                        $poin = [
                            ['graduation-cap', 'bg-purple-100 text-purple-800', 'Verifikasi Alumni', 'Ijazah atau SKL diperiksa manual oleh admin DAK.'],
                            ['store', 'bg-emerald-100 text-emerald-700', 'Katalog Produk Alumni', 'Lihat produk dari usaha terverifikasi dan pesan lewat keranjang.'],
                            ['wallet', 'bg-slate-100 text-slate-800', 'Pembayaran Online', 'Pembayaran diproses lewat Midtrans.'],
                        ];
                    @endphp
                    <div class="mt-8 space-y-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                        @foreach ($poin as [$ikon, $warna, $judul, $desk])
                            <div class="flex gap-4">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $warna }}">
                                    <x-icon :name="$ikon" class="size-5" />
                                </span>
                                <div>
                                    <h2 class="text-[17px] font-semibold text-slate-900">{{ $judul }}</h2>
                                    <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $desk }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 flex items-center justify-between gap-4 rounded-2xl bg-slate-100/80 px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="flex -space-x-2">
                                <span class="grid size-8 place-items-center rounded-full bg-purple-100 text-[11px] font-bold text-purple-900 ring-2 ring-white">AM</span>
                                <span class="grid size-8 place-items-center rounded-full bg-emerald-200 text-[11px] font-bold text-emerald-900 ring-2 ring-white">KT</span>
                                <span class="grid size-8 place-items-center rounded-full bg-purple-100 text-[11px] font-bold text-purple-900 ring-2 ring-white">YK</span>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ \App\Support\Statistik::format($stat['usaha']) }} Usaha Alumni</p>
                                <p class="text-xs text-slate-500">Tersebar di {{ $stat['provinsi'] }} Provinsi</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                            <x-icon name="circle-check" class="size-4" /> Terverifikasi DAK
                        </span>
                    </div>
                </div>

                {{-- Kartu login --}}
                <div class="order-1 lg:order-2">
                    <div class="rounded-[28px] border border-slate-100 bg-white p-6 shadow-2xl shadow-slate-900/10 sm:p-10">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-6">
                            <div>
                                <h2 class="text-3xl font-bold tracking-tight text-slate-900">Masuk Akun</h2>
                                <p class="mt-1.5 text-sm text-slate-500">Masuk untuk membeli produk atau mengelola usaha Anda</p>
                            </div>
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-purple-100 text-purple-800">
                                <x-icon name="lock" class="size-5" />
                            </span>
                        </div>

                        <form method="POST" action="{{ route('login.store') }}" x-data="{ show: false }" class="mt-8 space-y-6" novalidate>
                            @csrf

                            <div>
                                <label for="login" class="text-sm font-semibold text-slate-800">NIM atau Email</label>
                                <div class="relative mt-2">
                                    <x-icon name="user-circle" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
                                    <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username"
                                           placeholder="Contoh: 21.11.4567 atau nama@email.com"
                                           @class([
                                               'w-full rounded-xl border bg-slate-50 py-3.5 pl-12 pr-4 text-[15px] text-slate-900 placeholder:text-slate-500 transition focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-100 focus:border-purple-400',
                                               'border-red-300' => $errors->has('login'),
                                               'border-slate-300' => ! $errors->has('login'),
                                           ])>
                                </div>
                                <x-form.error name="login" />
                            </div>

                            <div>
                                <div class="flex items-center justify-between">
                                    <label for="password" class="text-sm font-semibold text-slate-800">Kata Sandi</label>
                                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-purple-800 hover:text-purple-950">Lupa Kata Sandi?</a>
                                </div>
                                <div class="relative mt-2">
                                    <x-icon name="lock" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
                                    <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="current-password"
                                           placeholder="Masukkan kata sandi portal Anda"
                                           @class([
                                               'w-full rounded-xl border bg-slate-50 py-3.5 pl-12 pr-12 text-[15px] text-slate-900 placeholder:text-slate-500 transition focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-100 focus:border-purple-400',
                                               'border-red-300' => $errors->has('password'),
                                               'border-slate-300' => ! $errors->has('password'),
                                           ])>
                                    <button type="button" @click="show = !show" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-700"
                                            :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                                        <x-icon name="eye" class="size-5" x-show="!show" />
                                        <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
                                    </button>
                                </div>
                                <x-form.error name="password" />
                            </div>

                            <div class="flex items-center justify-between">
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                                    <input type="checkbox" name="remember" value="1" @checked(old('remember', true))
                                           class="size-4.5 rounded border-slate-300 accent-purple-900">
                                    Ingat sesi di perangkat ini
                                </label>
                            </div>

                            <button class="flex w-full items-center justify-center gap-2 rounded-xl bg-purple-900 py-4 text-base font-semibold text-white shadow-lg shadow-purple-900/25 transition hover:bg-purple-800 focus:outline-none focus:ring-4 focus:ring-purple-200">
                                Masuk ke AlumniMap <x-icon name="arrow-right" class="size-5" />
                            </button>
                        </form>

                        <div class="my-7 flex items-center gap-3 text-xs text-slate-500">
                            <span class="h-px flex-1 bg-slate-200"></span> Belum memiliki akun? <span class="h-px flex-1 bg-slate-200"></span>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <a href="{{ route('register.alumni') }}"
                               class="flex items-center justify-center gap-2 rounded-xl border px-2 text-center border-purple-200 bg-purple-50/60 py-3.5 text-sm font-semibold text-purple-900 transition hover:bg-purple-100">
                                <x-icon name="graduation-cap" class="size-5" /> Daftar sebagai Alumni
                            </a>
                            <a href="{{ route('register.masyarakat') }}"
                               class="flex items-center justify-center gap-2 rounded-xl border px-2 text-center border-slate-200 bg-white py-3.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                <x-icon name="user-plus" class="size-5" /> Daftar Masyarakat Umum
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ringkasan layanan --}}
            @php
                $jaminan = [
                    ['circle-check', 'text-purple-800', 'Alumni Diperiksa', 'Ijazah atau SKL dicek admin DAK'],
                    ['shield-check', 'text-emerald-700', 'Ulasan Pengguna', 'Hanya pengguna yang masuk bisa mengulas'],
                    ['wallet', 'text-purple-800', 'Pembayaran Midtrans', 'Status pesanan bisa dicek kapan saja'],
                    ['flag', 'text-slate-700', 'Laporkan Usaha', 'Laporan ditinjau oleh admin'],
                ];
            @endphp
            <div class="mt-16 grid grid-cols-2 gap-8 border-t border-slate-200 pt-10 lg:grid-cols-4">
                @foreach ($jaminan as [$ikon, $warna, $judul, $desk])
                    <div class="text-center">
                        <span class="mx-auto grid size-10 place-items-center rounded-full bg-slate-100 {{ $warna }}">
                            <x-icon :name="$ikon" class="size-5" />
                        </span>
                        <p class="mt-3 text-sm font-semibold text-slate-900">{{ $judul }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $desk }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
