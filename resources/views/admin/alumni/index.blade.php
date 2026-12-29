@extends('layouts.portal')
@section('title', 'Verifikasi Alumni')
@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Verifikasi Alumni</h1>
    <p class="text-sm text-slate-500">Periksa ijazah dan data akademik sebelum alumni dapat mendaftarkan usaha.</p>
</div>

<x-ui.tabs :tabs="['menunggu' => 'Menunggu', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak', 'semua' => 'Semua']" :aktif="$tab" :hitung="$hitung" />

<form method="GET" class="my-4 flex flex-wrap gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="search" name="q" value="{{ request('q') }}" aria-label="Cari nama atau NIM" placeholder="Cari nama atau NIM…" class="min-w-52 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm focus:border-purple-700 focus:ring-purple-700">
    <select name="prodi" aria-label="Program studi" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
        <option value="">Semua prodi</option>
        @foreach (collect(config('amikom.program_studi'))->flatMap(fn ($prodi) => array_keys($prodi))->unique()->sort() as $p)
            <option value="{{ $p }}" @selected(request('prodi') === $p)>{{ $p }}</option>
        @endforeach
    </select>
    <select name="lulus" aria-label="Tahun lulus" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
        <option value="">Semua tahun lulus</option>
        @foreach ($tahunLulus as $t)<option value="{{ $t }}" @selected(request('lulus') == $t)>{{ $t }}</option>@endforeach
    </select>
    <button class="rounded-xl bg-purple-900 px-5 py-2 text-sm font-semibold text-white">Terapkan</button>
</form>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
    {{-- Daftar + aksi massal --}}
    <form method="POST" action="{{ route('admin.alumni.massal') }}" class="lg:col-span-2" x-data="{ pilih: [], tolak: false }">
        @csrf
        <input type="hidden" name="aksi" x-ref="aksi" value="setujui">
        <div class="rounded-2xl border border-slate-200 bg-white">
            @forelse ($daftar as $a)
                <div @class(['flex items-center gap-3 border-b border-slate-100 px-4 py-3 last:border-0', 'bg-purple-50' => $terpilih?->id === $a->id])>
                    @if ($a->status_verifikasi === 'pending')
                        <input type="checkbox" name="ids[]" value="{{ $a->id }}" aria-label="Pilih {{ $a->nama_lengkap }}" x-model="pilih" class="rounded border-slate-300 text-purple-900">
                    @else
                        <span class="w-4"></span>
                    @endif
                    <a href="{{ request()->fullUrlWithQuery(['pilih' => $a->id]) }}" class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $a->nama_lengkap }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $a->nim }} · {{ $a->prodi }} · Lulus {{ $a->tahun_lulus ?? '-' }}</p>
                    </a>
                    <x-ui.status :status="$a->status_verifikasi" />
                </div>
            @empty
                <p class="p-8 text-center text-sm text-slate-500">Tidak ada data.</p>
            @endforelse
        </div>

        @error('ids')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
        @error('alasan_penolakan')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror

        <div class="mt-3 flex flex-wrap items-center gap-2" x-show="pilih.length" x-cloak>
            <span class="text-xs text-slate-500" x-text="pilih.length + ' dipilih'"></span>
            <button type="submit" @click="$refs.aksi.value = 'setujui'" class="rounded-full bg-emerald-700 px-4 py-2 text-xs font-bold text-white">Setujui Terpilih</button>
            <button type="button" @click="tolak = !tolak" class="rounded-full border border-red-200 px-4 py-2 text-xs font-bold text-red-700">Tolak Terpilih</button>
        </div>
        <div x-show="tolak && pilih.length" x-cloak class="mt-2 flex gap-2">
            <input type="text" name="alasan_penolakan" aria-label="Alasan penolakan" placeholder="Alasan penolakan…" class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
            <button type="submit" @click="$refs.aksi.value = 'tolak'" class="rounded-xl bg-red-600 px-4 text-xs font-bold text-white">Tolak</button>
        </div>
        <div class="mt-4">{{ $daftar->links() }}</div>
    </form>

    {{-- Panel detail --}}
    <div class="lg:col-span-3">
        @if ($terpilih)
            @php $p = $terpilih; @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-6" x-data="{ tolak: false }">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $p->nama_lengkap }}</h2>
                        <p class="text-sm text-slate-500">{{ $p->user?->email }}</p>
                    </div>
                    <x-ui.status :status="$p->status_verifikasi" />
                </div>
                <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                    @foreach ([['NIM', $p->nim], ['Jenjang', $p->jenjang], ['Program Studi', $p->prodi], ['WhatsApp', $p->no_wa], ['Tahun Masuk', $p->tahun_masuk], ['Tahun Lulus', $p->tahun_lulus]] as [$k, $v])
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ $k }}</dt><dd class="font-semibold text-slate-800">{{ $v ?: '-' }}</dd></div>
                    @endforeach
                </dl>

                <h3 class="mb-2 mt-6 text-sm font-bold text-slate-900">Berkas Ijazah</h3>
                @if ($p->ijazahAda())
                    <div x-data="{ gagal: false }" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        @if ($p->ijazahJenis() === 'pdf')
                            <iframe src="{{ route('admin.alumni.ijazah', $p) }}" class="h-96 w-full" title="Ijazah {{ $p->nama_lengkap }}"></iframe>
                        @else
                            <img src="{{ route('admin.alumni.ijazah', $p) }}" alt="Ijazah {{ $p->nama_lengkap }}" class="mx-auto max-h-96" x-show="!gagal" x-on:error="gagal = true">
                            <p x-show="gagal" x-cloak class="p-4 text-sm text-red-700">Berkas tidak bisa dibuka. Berkas rusak atau kunci enkripsinya tidak cocok.</p>
                        @endif
                    </div>
                    <a href="{{ route('admin.alumni.ijazah', $p) }}" target="_blank" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-purple-800">Buka di tab baru <x-icon name="external" class="size-3" /></a>
                @else
                    <p class="rounded-xl border border-dashed border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">Berkas ijazah tidak ditemukan di penyimpanan (data contoh dari seeder tidak memiliki file fisik).</p>
                @endif

                @if ($p->alasan_penolakan)
                    <p class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800"><b>Alasan penolakan:</b> {{ $p->alasan_penolakan }}</p>
                @endif
                @if ($p->verified_at)
                    <p class="mt-3 text-xs text-slate-500">Diputuskan {{ $p->verified_at->translatedFormat('d M Y H:i') }} oleh {{ $p->verifier?->display_name ?? 'admin' }}</p>
                @endif

                @if ($p->status_verifikasi === 'pending')
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <form method="POST" action="{{ route('admin.alumni.setujui', $p) }}" class="space-y-3">
                            @csrf
                            <textarea name="catatan_internal" aria-label="Catatan internal" rows="2" placeholder="Catatan internal (opsional, tidak terlihat alumni)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">{{ old('catatan_internal', $p->catatan_internal) }}</textarea>
                            <div class="flex gap-2">
                                <button class="flex-1 rounded-full bg-emerald-700 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">Setujui</button>
                                <button type="button" @click="tolak = !tolak" class="flex-1 rounded-full border border-red-200 py-2.5 text-sm font-bold text-red-700 hover:bg-red-50">Tolak</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.alumni.tolak', $p) }}" x-show="tolak" x-cloak class="mt-3 space-y-2">
                            @csrf
                            <div class="flex flex-wrap gap-1.5">
                                @foreach (config('amikom.alasan_cepat_alumni') as $alasan)
                                    <button type="button" @click="$refs.alasan.value = @js($alasan)" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 hover:bg-slate-200">{{ $alasan }}</button>
                                @endforeach
                            </div>
                            <textarea x-ref="alasan" name="alasan_penolakan" aria-label="Alasan penolakan" rows="2" required placeholder="Alasan penolakan (dikirim ke alumni)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">{{ old('alasan_penolakan') }}</textarea>
                            @error('alasan_penolakan')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            <button class="w-full rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Konfirmasi Penolakan</button>
                        </form>
                    </div>
                @endif
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">Pilih alumni dari daftar untuk melihat detail.</div>
        @endif
    </div>
</div>
@endsection
