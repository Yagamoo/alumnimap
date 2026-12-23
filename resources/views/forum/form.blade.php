@extends('layouts.portal')
@section('title', $post->exists ? 'Ubah Postingan' : 'Tulis Postingan')
@php
    $input = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-purple-700 focus:ring-purple-700';
    $label = 'mb-1.5 block text-sm font-semibold text-slate-700';
    $nilai = fn ($kolom) => is_string(old($kolom, $post->{$kolom})) ? old($kolom, $post->{$kolom}) : '';
@endphp
@section('content')
<div class="mb-5">
    <a href="{{ $post->exists ? route('forum.show', $post) : route('forum.index') }}" class="text-xs font-semibold text-purple-800">← Kembali</a>
    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ $post->exists ? 'Ubah Postingan' : 'Tulis Postingan' }}</h1>
    <p class="text-sm text-slate-500">Semua pengguna yang sudah masuk bisa membacanya. Jangan tulis data pribadi.</p>
</div>
{{-- Tombol dimatikan setelah dikirim. Pencegahan postingan ganda yang sebenarnya ada di server. --}}
<form method="POST" action="{{ $post->exists ? route('forum.update', $post) : route('forum.store') }}" class="max-w-3xl space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
      x-data="{ kirim: false, panjang: 0 }" x-init="panjang = [...$refs.isi.value.trim()].length" @submit="kirim = true" @pageshow.window="kirim = false">
    @csrf @if ($post->exists) @method('PUT') @endif
    <div><label class="{{ $label }}" for="judul_post">Judul</label>
        <input id="judul_post" name="judul_post" value="{{ $nilai('judul_post') }}" required minlength="5" maxlength="200" autocomplete="off" class="{{ $input }}">
        <x-form.error name="judul_post" /></div>
    <div><label class="{{ $label }}" for="kategori_post">Kategori</label>
        <select id="kategori_post" name="kategori_post" required class="{{ $input }}"><option value="">Pilih kategori</option>
            @foreach (\App\Models\B2bForum::KATEGORI as $k => $teks)<option value="{{ $k }}" @selected($nilai('kategori_post') === $k)>{{ $teks }}</option>@endforeach</select>
        <x-form.error name="kategori_post" /></div>
    <div><label class="{{ $label }}" for="isi_post">Isi</label>
        <textarea id="isi_post" name="isi_post" x-ref="isi" @input="panjang = [...$el.value.trim()].length" rows="10" required minlength="20" class="{{ $input }}">
{{ $nilai('isi_post') }}</textarea>
        <p class="mt-1 text-xs text-slate-500"><span x-text="panjang.toLocaleString('id-ID')" :class="panjang > 5000 && 'font-bold text-red-600'">0</span> dari 5.000 karakter, minimal 20.</p>
        <x-form.error name="isi_post" /></div>
    <button :disabled="kirim" class="rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white disabled:opacity-60">{{ $post->exists ? 'Simpan Perubahan' : 'Terbitkan' }}</button>
</form>
@endsection
