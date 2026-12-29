@extends('layouts.portal')
@section('title', 'Verifikasi Usaha')
@section('content')
<div class="mb-4">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Verifikasi Usaha</h1>
    <p class="text-sm text-slate-500">Cocokkan data usaha, NIB, dan lokasi sebelum tampil di peta.</p>
</div>

<x-ui.tabs :tabs="['menunggu' => 'Menunggu', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak', 'semua' => 'Semua']" :aktif="$tab" :hitung="$hitung" />

<form method="GET" class="my-4 flex flex-wrap gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="search" name="q" value="{{ request('q') }}" aria-label="Cari nama usaha" placeholder="Cari nama usaha…" class="min-w-52 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm">
    <select name="klaster" aria-label="Klaster" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
        <option value="">Semua klaster</option>
        @foreach ($klasterList as $k)<option value="{{ $k->id }}" @selected(request('klaster') == $k->id)>{{ $k->nama_kategori }}</option>@endforeach
    </select>
    <button class="rounded-xl bg-purple-900 px-5 py-2 text-sm font-semibold text-white">Terapkan</button>
</form>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
    <form method="POST" action="{{ route('admin.usaha.massal') }}" class="lg:col-span-2" x-data="{ pilih: [], tolak: false }">
        @csrf
        <input type="hidden" name="aksi" x-ref="aksi" value="setujui">
        <div class="rounded-2xl border border-slate-200 bg-white">
            @forelse ($daftar as $b)
                <div @class(['flex items-center gap-3 border-b border-slate-100 px-4 py-3 last:border-0', 'bg-purple-50' => $terpilih?->id === $b->id])>
                    @if ($b->status_verifikasi === 'pending')
                        <input type="checkbox" name="ids[]" value="{{ $b->id }}" aria-label="Pilih {{ $b->nama_usaha }}" x-model="pilih" class="rounded border-slate-300 text-purple-900">
                    @else<span class="w-4"></span>@endif
                    <a href="{{ request()->fullUrlWithQuery(['pilih' => $b->id]) }}" class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $b->nama_usaha }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $b->category?->nama_kategori }} · {{ $b->alumniProfile?->nama_lengkap }}</p>
                    </a>
                    <x-ui.status :status="$b->status_verifikasi" />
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

    <div class="lg:col-span-3">
        @if ($terpilih)
            @php $b = $terpilih; @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-6" x-data="{ tolak: false }">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $b->nama_usaha }}</h2>
                        <p class="text-sm text-slate-500">{{ $b->category?->nama_kategori }} · pemilik {{ $b->alumniProfile?->nama_lengkap }} ({{ $b->alumniProfile?->badge }})</p>
                    </div>
                    <x-ui.status :status="$b->status_verifikasi" />
                </div>

                <p class="mt-4 text-sm text-slate-600">{{ $b->deskripsi ?: 'Belum ada deskripsi.' }}</p>

                <dl class="mt-5 grid grid-cols-2 gap-4 text-sm">
                    @foreach ([['Alamat', $b->alamat_lengkap], ['Kota / Provinsi', trim($b->kota_kabupaten.', '.$b->provinsi, ', ')], ['WhatsApp', $b->kontak_bisnis], ['Email', $b->email_bisnis], ['Jam Operasional', $b->jam_operasional], ['Koordinat', $b->latitude ? $b->latitude.', '.$b->longitude : null]] as [$k, $v])
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">{{ $k }}</dt><dd class="font-semibold text-slate-800">{{ $v ?: '-' }}</dd></div>
                    @endforeach
                </dl>

                @if ($b->latitude && $b->longitude)
                    <div class="mt-5 h-48 overflow-hidden rounded-xl border border-slate-200" x-data="petaTampil({ lat: {{ (float) $b->latitude }}, lng: {{ (float) $b->longitude }}, warna: '{{ $b->category?->warna() ?? '#581C87' }}', ikon: @js($b->category?->ikonSvg() ?? '') })"><div x-ref="peta" class="size-full"></div></div>
                @endif

                {{-- Matriks kelengkapan legalitas --}}
                <h3 class="mb-2 mt-6 text-sm font-bold text-slate-900">Legalitas & Kelengkapan</h3>
                @php $kl = $b->kelengkapan(); @endphp
                <div class="grid gap-2 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Nomor NIB (13 digit)' => strlen((string) $b->nomor_nib) === 13,
                        'Berkas NIB' => filled($b->file_nib),
                        'Titik koordinat' => filled($b->latitude),
                        'Logo usaha' => filled($b->logo_bisnis),
                    ] as $label => $ok)
                        <div class="flex items-center gap-2 rounded-xl border px-3 py-2 {{ $ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                            <x-icon :name="$ok ? 'circle-check' : 'alert'" class="size-4" /> {{ $label }}
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-slate-500">NIB: <span class="font-mono font-semibold">{{ $b->nomor_nib ?: '-' }}</span> · Kelengkapan profil {{ $kl['persen'] }}%
                    @if ($b->file_nib)· <a class="font-semibold text-purple-800" target="_blank" href="{{ route('admin.usaha.nib', $b) }}">Lihat berkas NIB</a>@endif
                </p>

                @if ($b->alasan_penolakan)<p class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800"><b>Alasan penolakan:</b> {{ $b->alasan_penolakan }}</p>@endif

                @if ($b->status_verifikasi === 'pending')
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <form method="POST" action="{{ route('admin.usaha.setujui', $b) }}" class="space-y-3">
                            @csrf
                            <textarea name="catatan_internal" aria-label="Catatan internal" rows="2" placeholder="Catatan internal (opsional)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">{{ old('catatan_internal', $b->catatan_internal) }}</textarea>
                            <div class="flex gap-2">
                                <button class="flex-1 rounded-full bg-emerald-700 py-2.5 text-sm font-bold text-white">Setujui</button>
                                <button type="button" @click="tolak = !tolak" class="flex-1 rounded-full border border-red-200 py-2.5 text-sm font-bold text-red-700">Tolak</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.usaha.tolak', $b) }}" x-show="tolak" x-cloak class="mt-3 space-y-2">
                            @csrf
                            <div class="flex flex-wrap gap-1.5">
                                @foreach (config('amikom.alasan_cepat_usaha') as $alasan)
                                    <button type="button" @click="$refs.alasan.value = @js($alasan)" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 hover:bg-slate-200">{{ \Illuminate\Support\Str::limit($alasan, 40) }}</button>
                                @endforeach
                            </div>
                            <textarea x-ref="alasan" name="alasan_penolakan" aria-label="Alasan penolakan" rows="2" required placeholder="Alasan penolakan (dikirim ke alumni)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                            <button class="w-full rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Konfirmasi Penolakan</button>
                        </form>
                    </div>
                @endif
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">Pilih usaha dari daftar untuk melihat detail.</div>
        @endif
    </div>
</div>
@endsection
