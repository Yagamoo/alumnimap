@extends('layouts.portal')
@section('title', 'Ubah Data Alumni')
@php
    $input = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-purple-700 focus:ring-purple-700';
    $label = 'mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500';
    $prodiKini = old('program_studi', $profil->jenjang.'|'.$profil->prodi);
    $isian = [
        'nama_lengkap' => ['Nama Lengkap', 'text', $profil->nama_lengkap],
        'email' => ['Email', 'email', $akun->email],
        'no_wa' => ['Nomor WhatsApp', 'tel', \App\Support\Phone::tampil($profil->no_wa)],
        'nim' => ['NIM', 'text', $profil->nim],
        'tahun_masuk' => ['Tahun Masuk', 'number', $profil->tahun_masuk],
        'tahun_lulus' => ['Tahun Lulus', 'number', $profil->tahun_lulus],
    ];
@endphp
@section('content')
<div class="mb-5">
    <a href="{{ route('admin.data.index', ['tab' => 'alumni']) }}" class="text-xs font-semibold text-purple-800">← Kembali ke daftar</a>
    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Ubah Data Alumni</h1>
    <p class="text-sm text-slate-500">Kata sandi, ijazah, dan status verifikasi tidak diubah di sini. Kolom yang berubah dicatat di audit log.</p>
</div>

<form method="POST" action="{{ route('admin.data.akun.update', $akun) }}" class="max-w-3xl space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
    @csrf @method('PUT')
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($isian as $nama => [$teks, $jenis, $nilai])
            <div><label class="{{ $label }}" for="{{ $nama }}">{{ $teks }} *</label>
                <input id="{{ $nama }}" type="{{ $jenis }}" name="{{ $nama }}" value="{{ old($nama, $nilai) }}" required class="{{ $input }}">
                <x-form.error :name="$nama" /></div>
        @endforeach
        <div class="sm:col-span-2"><label class="{{ $label }}" for="program_studi">Jenjang & Program Studi *</label>
            <select id="program_studi" name="program_studi" required class="{{ $input }}"><option value="">Pilih…</option>
                @foreach (config('amikom.program_studi') as $jenjang => $daftar)
                    @foreach ($daftar as $prodi => $fakultas)
                        <option value="{{ $jenjang }}|{{ $prodi }}" @selected($prodiKini === $jenjang.'|'.$prodi)>{{ $jenjang }} - {{ $prodi }}</option>
                    @endforeach
                @endforeach
            </select>
            <x-form.error name="program_studi" /></div>
    </div>
    <button class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white">Simpan Perubahan</button>
</form>
@endsection
