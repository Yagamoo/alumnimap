@extends('layouts.app')
@section('title', 'Lupa Kata Sandi')
@section('content')
<section class="mx-auto max-w-lg px-4 pb-20 pt-12 sm:px-6">
    <div class="rounded-[28px] border border-slate-100 bg-white p-6 shadow-xl shadow-slate-900/10 sm:p-10">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Lupa Kata Sandi</h1>
        @if (session('terkirim'))
            <div role="status" class="mt-6 flex gap-3 rounded-xl border border-purple-200 bg-purple-50 p-4 text-sm text-purple-900"><x-icon name="mail" class="mt-0.5 size-5 shrink-0" />
                <p>Jika email itu terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim.</p></div>
            <p class="mt-4 text-sm text-slate-600">Tautannya berlaku {{ config('auth.passwords.users.expire') }} menit. Periksa juga folder spam. Jika belum masuk, tunggu satu menit lalu <a href="{{ route('password.request') }}" class="font-semibold text-purple-800 underline">minta lagi</a>.</p>
        @else
            <p class="mt-2 text-sm text-slate-600">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
            <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-6" novalidate>
                @csrf
                <x-form.input name="email" type="email" label="Email" icon="at-sign" required autofocus placeholder="nama@email.com" autocomplete="email" />
                <button class="w-full rounded-xl bg-purple-900 py-4 text-base font-semibold text-white hover:bg-purple-800 focus:outline-none focus:ring-4 focus:ring-purple-200">Kirim Tautan</button>
            </form>
        @endif
        <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-semibold text-purple-800">Kembali ke halaman masuk</a>
    </div>
</section>
@endsection
