@extends('layouts.portal')
@section('title', 'Pencairan Dana')
@section('content')
@php
    $R = fn ($n) => \App\Support\Rupiah::format($n);
    $input = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm';
    $label = 'block text-xs font-semibold text-slate-600';
@endphp
<div class="mb-4"><h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pencairan Dana</h1>
    <p class="text-sm text-slate-500">Periksa pengajuan, transfer lewat bank, lalu catat hasilnya di sini.</p></div>

<div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([['Belum dicairkan', $total['belum'], 'Sudah boleh dicairkan, dikurangi yang sudah ditransfer'], ['Tersedia', $total['tersedia'], 'Belum diajukan penjual'], ['Dalam pengajuan', $total['aktif'], 'Diajukan dan diproses'], ['Tertahan', $total['tertahan'], 'Belum bisa dicairkan']] as [$judul, $nilai, $ket])
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-xs font-semibold text-slate-500">{{ $judul }}</p>
            <p class="mt-1 break-words text-xl font-extrabold tabular-nums text-slate-900">{{ $R($nilai) }}</p><p class="mt-1 text-xs text-slate-500">{{ $ket }}</p></div>
    @endforeach
</div>
@if ($total['usaha_negatif'])<p class="mb-3 rounded-xl bg-red-50 p-3 text-sm text-red-800"><b>{{ $total['usaha_negatif'] }} usaha bersaldo negatif</b>, totalnya {{ $R($total['negatif']) }}.</p>@endif
@if ($total['tanpa_tanggal']['jumlah'])
<details class="mb-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
    <summary><b>{{ $total['tanpa_tanggal']['jumlah'] }} pesanan selesai tanpa tanggal selesai</b> ({{ $R($total['tanpa_tanggal']['nilai']) }}) tidak ikut dihitung ke saldo. <span class="font-semibold underline">Lihat rinciannya</span></summary>
    <ul class="mt-2 divide-y divide-amber-200">
        @foreach ($tanpaTanggal as $o)
            <li class="flex flex-wrap justify-between gap-x-4 py-2"><span class="min-w-0 break-words"><b>{{ $o->order_number }}</b> · {{ $o->business?->nama_usaha ?? 'Usaha sudah dihapus' }}
                <span class="block text-xs">Dipesan {{ $o->created_at->translatedFormat('d M Y H:i') }}</span></span><b class="tabular-nums">{{ $R($o->total_bayar) }}</b></li>
        @endforeach
    </ul>
    <p class="mt-2">Alasannya: dana baru bisa dicairkan {{ config('pencairan.masa_tunggu_hari') }} hari setelah pesanan selesai. Tanpa tanggal selesai, masa tunggu itu tidak bisa dihitung.</p>
</details>
@endif

<x-ui.tabs :tabs="$daftarTab" :aktif="$tab" :hitung="$hitung" />
@if ($errors->any())<div role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $galat)<p>{{ $galat }}</p>@endforeach</div>@endif
@if ($tab === 'diajukan')<p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900"><b>Transfer hanya setelah statusnya Diproses.</b> Selama masih Diajukan, penjual bisa membatalkannya.</p>
@elseif ($tab === 'diproses')<p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Transfer sesuai jumlah dan rekening di bawah, lalu catat. Jangan transfer dua kali: cek mutasi bank jika ragu.</p>@endif

<div class="mt-4 space-y-4">
@forelse ($daftar as $p)
    @php
        $pemilik = $p->business->alumniProfile;
        $s = $saldo[$p->business_id] ?? null;
        $peringatan = $s ? \App\Support\AlurPencairan::peringatan($p->business, $s) : [];
        $nomor = $p->nomorTerbaca();
        $dasar = $pesanan[$p->business_id] ?? collect();
    @endphp
    <article class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0"><p class="text-xl font-extrabold tabular-nums text-slate-900">{{ $R($p->jumlah) }}</p>
                <p class="break-words font-semibold text-slate-700">{{ $p->business->nama_usaha }}</p>
                <p class="text-xs text-slate-500">Diajukan {{ $p->diajukan_at->translatedFormat('d M Y H:i') }}@if ($p->diproses_at) · Diproses {{ $p->diproses_at->translatedFormat('d M Y H:i') }} oleh {{ $p->pemroses?->display_name }}@endif</p></div>
            <x-ui.status :status="'cair_'.$p->status" />
        </div>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            <div class="min-w-0 break-words"><dt class="text-xs text-slate-500">Pemilik usaha</dt><dd>{{ $pemilik?->nama_lengkap }}@if ($pemilik?->no_wa) · <a href="https://wa.me/{{ $pemilik->no_wa }}" target="_blank" rel="noopener" class="text-purple-800 underline">+{{ $pemilik->no_wa }}</a>@endif</dd></div>
            <div class="min-w-0 break-words"><dt class="text-xs text-slate-500">Rekening tujuan</dt>
                <dd>{{ $p->nama_bank }} · <b class="break-all text-slate-900">{{ $tab === 'riwayat' ? $p->nomorSamar() : ($nomor ?? \App\Models\PencairanDana::TIDAK_TERBACA) }}</b> · {{ $p->nama_pemilik }}</dd></div>
            @if ($s)
                <div><dt class="text-xs text-slate-500">Saldo tersedia setelah pencairan ini</dt><dd class="font-semibold tabular-nums {{ $s->tersedia < 0 ? 'text-red-700' : 'text-slate-900' }}">{{ $R($s->tersedia) }}</dd></div>
                <div><dt class="text-xs text-slate-500">Saldo tertahan · sudah ditransfer</dt><dd class="tabular-nums">{{ $R($s->totalTertahan()) }} · {{ $R($s->ditransfer) }}</dd></div>
            @endif
        </dl>

        @if ($s)
            <details class="mt-3 rounded-xl bg-slate-50 p-3 text-sm"><summary class="cursor-pointer font-semibold text-slate-700">{{ $dasar->count() }} pesanan pembentuk saldo, total {{ $R($s->nilaiDihitung) }}</summary>
                <ul class="mt-2 max-h-64 divide-y divide-slate-200 overflow-y-auto">
                    @foreach ($dasar->take(100) as $o)
                        <li class="flex flex-wrap justify-between gap-x-3 py-1.5"><span class="break-all">{{ $o->order_number }} <span class="text-xs text-slate-500">selesai {{ $o->selesai_at->translatedFormat('d M Y') }}</span></span><span class="tabular-nums">{{ $R($o->total_bayar) }}</span></li>
                    @endforeach
                </ul>
                @if ($dasar->count() > 100)<p class="mt-2 text-xs text-slate-500">Menampilkan 100 pesanan terbaru dari {{ $dasar->count() }}.</p>@endif
            </details>
            @if ($peringatan)<p class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-800"><b>Perhatian:</b> {{ implode(' ', $peringatan) }}</p>@endif
        @endif

        @if ($tab === 'riwayat')
            @if ($p->status === 'ditransfer')
                <p class="mt-3 break-words rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">Ditransfer {{ $p->tanggal_transfer->translatedFormat('d M Y') }}. Nomor referensi: {{ $p->nomor_referensi }}@if ($p->catatan_admin)<span class="block">Catatan: {{ $p->catatan_admin }}</span>@endif
                    <span class="block text-xs text-emerald-800">{{ $p->penyelesai?->display_name }} · {{ $p->ditransfer_at->translatedFormat('d M Y H:i') }}</span></p>
                @if ($p->bukti_transfer)<a href="{{ route('admin.pencairan.bukti', $p) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-purple-800 underline">Lihat bukti transfer</a>@endif
            @elseif ($p->status === 'ditolak')
                <p class="mt-3 break-words rounded-xl bg-red-50 p-3 text-sm text-red-800">Alasan ditolak: {{ $p->alasan_penolakan }}
                    <span class="block text-xs">{{ $p->penyelesai?->display_name }} · {{ $p->ditolak_at->translatedFormat('d M Y H:i') }}</span></p>
            @else
                <p class="mt-3 text-sm text-slate-500">Dibatalkan penjual {{ $p->dibatalkan_at->translatedFormat('d M Y H:i') }}</p>
            @endif
        @else
            <div class="mt-4 space-y-4 border-t border-slate-100 pt-4">
                @if ($tab === 'diajukan')
                    @if (! $peringatan && $nomor !== null)
                        <form method="POST" action="{{ route('admin.pencairan.proses', $p) }}">@csrf<button class="rounded-full bg-purple-900 px-5 py-2.5 text-sm font-semibold text-white">Tandai Diproses</button></form>
                    @else
                        <p class="text-sm text-slate-600">Pengajuan ini belum bisa diproses. Anda tetap bisa menolaknya.</p>
                    @endif
                @else
                    <form method="POST" action="{{ route('admin.pencairan.transfer', $p) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2">@csrf
                        <label class="{{ $label }}">Tanggal transfer<input type="date" name="tanggal_transfer" required value="{{ now()->toDateString() }}" min="{{ $p->diajukan_at->toDateString() }}" max="{{ now()->toDateString() }}" class="{{ $input }}"></label>
                        <label class="{{ $label }}">Nomor referensi (terlihat oleh penjual)<input name="nomor_referensi" required maxlength="100" autocomplete="off" class="{{ $input }}"></label>
                        <label class="{{ $label }}">Bukti transfer, opsional (PDF, JPG, PNG, maks. 2 MB)<input type="file" name="bukti_transfer" accept=".pdf,.jpg,.jpeg,.png" class="{{ $input }}"></label>
                        <label class="{{ $label }}">Catatan admin, opsional<input name="catatan_admin" maxlength="400" class="{{ $input }}"></label>
                        @if ($peringatan)
                            <label class="flex items-start gap-2 text-sm font-semibold text-red-800 sm:col-span-2"><input type="checkbox" name="konfirmasi" value="1" required class="mt-0.5 size-4 accent-red-700"> Saya sudah membaca peringatan di atas, dan uangnya memang sudah saya transfer.</label>
                        @endif
                        <div class="sm:col-span-2"><button class="rounded-full bg-purple-900 px-5 py-2.5 text-sm font-semibold text-white">Catat Sudah Ditransfer</button></div>
                    </form>
                @endif
                <details><summary class="cursor-pointer text-sm font-semibold text-red-700">Tolak pengajuan</summary>
                    <form method="POST" action="{{ route('admin.pencairan.tolak', $p) }}" class="mt-3 space-y-3">@csrf
                        <label class="{{ $label }}">Alasan penolakan (terlihat oleh penjual)<textarea name="alasan" rows="2" required minlength="5" maxlength="400" class="{{ $input }}"></textarea></label>
                        @if ($tab === 'diproses')
                            <label class="flex items-start gap-2 text-sm font-semibold text-slate-800"><input type="checkbox" name="belum_transfer" value="1" required class="mt-0.5 size-4 accent-red-700"> <span>Uangnya belum saya transfer. <span class="block font-normal text-slate-600">Menolak mengembalikan jumlah ini ke saldo, jadi penjual bisa menariknya lagi.</span></span></label>
                        @endif
                        <button class="rounded-full bg-red-600 px-5 py-2.5 text-sm font-semibold text-white">Tolak</button></form></details>
            </div>
        @endif
    </article>
@empty
    <p class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">Tidak ada pencairan di tab ini.</p>
@endforelse
</div>
<div class="mt-4">{{ $daftar->links() }}</div>
@endsection
