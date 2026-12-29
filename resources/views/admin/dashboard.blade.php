@extends('layouts.portal')
@section('title', 'Pusat Kendali')
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pusat Kendali</h1>
    <p class="text-sm text-slate-500">Ringkasan verifikasi dan moderasi AlumniMap Amikom.</p>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="Alumni Terverifikasi" :nilai="$stat['alumni']" ikon="graduation-cap" :catatan="$stat['alumni_pending'].' menunggu verifikasi'" :href="route('admin.alumni.index')" />
    <x-ui.stat label="Usaha Aktif" :nilai="$stat['usaha']" ikon="store" warna="emerald" :catatan="$stat['usaha_pending'].' menunggu verifikasi'" :href="route('admin.usaha.index')" />
    <x-ui.stat label="Laporan Aktif" :nilai="$stat['laporan']" ikon="flag" warna="red" catatan="Perlu ditinjau" :href="route('admin.laporan.index')" />
    <x-ui.stat label="Total Pengguna" :nilai="$stat['pengguna']" ikon="users" warna="blue" catatan="Alumni, masyarakat, admin" :href="route('admin.data.index')" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Antrian Alumni</h2>
            <a href="{{ route('admin.alumni.index') }}" class="text-xs font-semibold text-purple-800 hover:underline">Lihat semua</a>
        </div>
        @forelse ($antrianAlumni as $a)
            <a href="{{ route('admin.alumni.index', ['pilih' => $a->id]) }}" class="flex items-center justify-between gap-3 border-t border-slate-100 py-3 first:border-0 hover:bg-slate-50">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $a->nama_lengkap }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $a->nim }} · {{ $a->prodi }} · {{ $a->tahun_lulus ?? '-' }}</p>
                </div>
                <span class="shrink-0 text-xs text-slate-500">{{ $a->created_at?->diffForHumans() }}</span>
            </a>
        @empty
            <p class="py-6 text-center text-sm text-slate-500">Tidak ada antrian. 🎉</p>
        @endforelse
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Antrian Usaha</h2>
            <a href="{{ route('admin.usaha.index') }}" class="text-xs font-semibold text-purple-800 hover:underline">Lihat semua</a>
        </div>
        @forelse ($antrianUsaha as $b)
            <a href="{{ route('admin.usaha.index', ['pilih' => $b->id]) }}" class="flex items-center justify-between gap-3 border-t border-slate-100 py-3 first:border-0 hover:bg-slate-50">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $b->nama_usaha }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $b->category?->nama_kategori }} · {{ $b->alumniProfile?->nama_lengkap }}</p>
                </div>
                <span class="shrink-0 text-xs text-slate-500">{{ $b->created_at?->diffForHumans() }}</span>
            </a>
        @empty
            <p class="py-6 text-center text-sm text-slate-500">Tidak ada antrian.</p>
        @endforelse
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-4 font-bold text-slate-900">Sebaran Klaster Industri</h2>
        @php $maks = max(1, $klaster->max('total')); @endphp
        <div class="space-y-3">
            @foreach ($klaster as $k)
                <div>
                    <div class="mb-1 flex justify-between text-xs"><span class="font-semibold text-slate-700">{{ $k->nama_kategori }}</span><span class="text-slate-500">{{ $k->total }} usaha</span></div>
                    <div class="h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full" style="width: {{ $k->total / $maks * 100 }}%; background: {{ $k->warna() }}"></div></div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Laporan Mendesak</h2>
            <a href="{{ route('admin.laporan.index') }}" class="text-xs font-semibold text-purple-800 hover:underline">Lihat semua</a>
        </div>
        @forelse ($laporan as $l)
            <div class="border-t border-slate-100 py-3 first:border-0 hover:bg-slate-50">
                <div class="flex items-center justify-between gap-2">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $l->business?->nama_usaha }}</p>
                    <x-ui.status :status="$l->status_laporan" />
                </div>
                <p class="text-xs text-slate-500">{{ $l->labelAlasan() }} · oleh {{ $l->user?->display_name }}</p>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-slate-500">Tidak ada laporan aktif.</p>
        @endforelse
    </section>
</div>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="font-bold text-slate-900">Aktivitas Terbaru</h2>
        <a href="{{ route('admin.audit.index') }}" class="text-xs font-semibold text-purple-800 hover:underline">Audit log lengkap</a>
    </div>
    @forelse ($log as $l)
        @php [$label] = $l->meta(); @endphp
        <div class="flex items-start justify-between gap-3 border-t border-slate-100 py-2.5 first:border-0">
            <p class="text-sm text-slate-700"><span class="font-semibold text-slate-900">{{ $label }}</span> — {{ $l->keterangan }}</p>
            <span class="shrink-0 text-xs text-slate-500">{{ $l->created_at?->diffForHumans() }}</span>
        </div>
    @empty
        <p class="py-6 text-center text-sm text-slate-500">Belum ada aktivitas.</p>
    @endforelse
</section>
@endsection
