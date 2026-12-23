@extends('layouts.app')
@section('title', 'Atur Ulang Kata Sandi')
@section('content')
{{-- Email dan token dibaca browser dari bagian alamat setelah "#", yang tidak pernah dikirim ke server. --}}
<section class="mx-auto max-w-3xl px-4 pb-20 pt-12 sm:px-6" x-data="tautanReset(@js($email), @js($token))">
    <div class="rounded-[28px] border border-slate-100 bg-white p-6 shadow-xl shadow-slate-900/10 sm:p-10">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Atur Ulang Kata Sandi</h1>
        <div @unless ($gagal) x-show="! token" x-cloak @endunless>
            <div role="alert" class="mt-6 flex gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900"><x-icon name="alert" class="mt-0.5 size-5 shrink-0" />
                <p>Tautan ini tidak berlaku lagi. Tautan hanya bisa dipakai sekali dan berlaku {{ config('auth.passwords.users.expire') }} menit.</p></div>
            <a href="{{ route('password.request') }}" class="mt-6 inline-flex rounded-xl bg-purple-900 px-6 py-3.5 text-sm font-semibold text-white hover:bg-purple-800">Minta Tautan Baru</a>
        </div>
        @unless ($gagal)
            <noscript><p class="mt-6 text-sm text-red-700">Halaman ini membutuhkan JavaScript. Aktifkan JavaScript, lalu buka lagi tautan dari email.</p></noscript>
            <form method="POST" action="{{ route('password.update') }}" class="mt-2" x-show="token" x-cloak novalidate>
                @csrf
                <input type="hidden" name="email" :value="email" value="{{ $email }}">
                <input type="hidden" name="token" :value="token" value="{{ $token }}">
                <p class="mb-6 break-words text-sm text-slate-600">Untuk akun <b x-text="email" class="text-slate-900"></b>. Setelah disimpan, semua perangkat akan dikeluarkan.</p>
                @include('auth.partials.password-fields')
                <button class="mt-6 w-full rounded-xl bg-purple-900 py-4 text-base font-semibold text-white hover:bg-purple-800 focus:outline-none focus:ring-4 focus:ring-purple-200">Simpan Kata Sandi</button>
            </form>
        @endunless
    </div>
</section>
@endsection
