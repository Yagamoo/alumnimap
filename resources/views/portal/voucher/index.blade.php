@extends('layouts.portal')
@section('title', 'Voucher Promo')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Voucher Promo</h1><p class="text-sm text-slate-500">Buat kode promo untuk pembeli usaha Anda.</p></div>
    @if ($usaha && ! $terkunci)
        <a href="{{ route('portal.voucher.create', $usaha) }}" class="inline-flex items-center gap-2 rounded-full bg-purple-900 px-5 py-2.5 text-sm font-semibold text-white"><x-icon name="plus" class="size-4" /> Tambah Voucher</a>
    @endif
</div>
@include('portal.partials.pilih-usaha', ['rute' => 'portal.voucher.index'])

@if ($usaha)
<div x-data="{ hapus: null }">
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($voucher as $v)
            @php $persen = $v->tipe_diskon === 'persentase'; $terpakai = $v->jumlah_terpakai > 0 || $v->orders_count > 0; @endphp
            <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-4">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="break-all font-mono text-base font-bold tracking-wide text-slate-900">{{ $v->kode_promo }}</h2>
                    <x-ui.status :status="$v->status()" data-status="{{ $v->status() }}" class="shrink-0" />
                </div>
                <p class="mt-1 text-sm font-semibold text-purple-900">Diskon {{ $persen ? (int) $v->nilai_diskon.'%' : \App\Support\Rupiah::format($v->nilai_diskon) }}@if ($v->maks_potongan), maks. {{ \App\Support\Rupiah::format($v->maks_potongan) }}@endif</p>
                @if ($v->deskripsi_promo)<p class="mt-1 text-xs text-slate-500">{{ $v->deskripsi_promo }}</p>@endif
                <dl class="my-3 grid grid-cols-2 gap-2 text-xs">
                    <div><dt class="text-slate-500">Minimal pembelian</dt><dd class="font-semibold text-slate-700">{{ $v->min_pembelian > 0 ? \App\Support\Rupiah::format($v->min_pembelian) : 'Tanpa minimal' }}</dd></div>
                    <div><dt class="text-slate-500">Terpakai</dt><dd class="font-semibold text-slate-700">{{ number_format($v->jumlah_terpakai, 0, ',', '.') }} dari {{ number_format($v->kuota_penggunaan, 0, ',', '.') }}</dd></div>
                    <div class="col-span-2"><dt class="text-slate-500">Masa berlaku</dt><dd class="font-semibold text-slate-700">{{ $v->tanggal_mulai->translatedFormat('d M Y H:i') }} – {{ $v->tanggal_berakhir->translatedFormat('d M Y H:i') }} WIB</dd></div>
                </dl>
                <div class="mt-auto">
                    @unless ($terkunci)
                        <div class="flex flex-wrap items-center gap-3 text-xs font-bold">
                            <a href="{{ route('portal.voucher.edit', $v) }}" class="text-purple-800">Ubah</a>
                            <form method="POST" action="{{ route('portal.voucher.status', $v) }}" class="flex">@csrf
                                <input type="hidden" name="is_active" value="{{ $v->is_active ? 0 : 1 }}">
                                <button class="{{ $v->is_active ? 'text-slate-600' : 'text-emerald-700' }}">{{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            @if ($terpakai)<span class="font-medium text-slate-500">Sudah dipakai, tidak bisa dihapus</span>
                            @else<button type="button" @click="hapus = { url: '{{ route('portal.voucher.destroy', $v) }}', nama: @js($v->kode_promo) }" class="text-red-700">Hapus</button>@endif
                        </div>
                    @endunless
                </div>
            </article>
        @empty
            <p class="col-span-full rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">Belum ada voucher untuk usaha ini.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $voucher->links() }}</div>

<div x-show="hapus" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-900/50 p-4" @keydown.escape.window="hapus = null">
    <form method="POST" :action="hapus?.url" @click.outside="hapus = null" class="w-full max-w-sm space-y-3 rounded-2xl bg-white p-6">
        @csrf @method('DELETE')
        <h3 class="break-words text-lg font-bold text-slate-900">Hapus <span x-text="hapus?.nama"></span>?</h3>
        <p class="text-sm text-slate-500">Voucher dihapus permanen dan kodenya tidak bisa dipakai pembeli lagi.</p>
        <div class="flex gap-2"><button type="button" @click="hapus = null" class="flex-1 rounded-full border border-slate-200 py-2.5 text-sm font-semibold">Batal</button>
            <button class="flex-1 rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Hapus</button></div>
    </form>
</div>
</div>
@endif
@endsection
