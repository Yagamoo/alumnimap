@extends('layouts.portal')
@section('title', 'Verifikasi Ulang')
@section('content')
<div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6">
    <h1 class="text-xl font-extrabold text-slate-900">Unggah Ulang Ijazah</h1>
    <p class="mt-2 rounded-xl bg-red-50 p-3 text-sm text-red-800"><b>Alasan penolakan:</b> {{ $profil->alasan_penolakan }}</p>
    <form method="POST" action="{{ route('portal.verifikasi-ulang.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
        @csrf
        <input type="file" name="file_ijazah" aria-label="Berkas ijazah atau SKL" accept=".pdf,.jpg,.jpeg,.png" required class="block w-full rounded-xl border border-slate-200 p-3 text-sm">
        @error('file_ijazah')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
        <p class="text-xs text-slate-500">PDF, JPG, atau PNG, maksimal 2 MB. Berkas ijazah dienkripsi (AES-256) dan hanya bisa dibuka admin.</p>
        <button class="w-full rounded-full bg-purple-900 py-3 text-sm font-bold text-white">Kirim untuk Diverifikasi</button>
    </form>
</div>
@endsection
