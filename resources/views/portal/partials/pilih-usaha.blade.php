{{-- Pemilih usaha + alasan jika katalognya hanya bisa dilihat. Butuh: $daftar, $usaha, $terkunci, $rute. --}}
@if ($daftar->isEmpty())
    <p class="rounded-2xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">Belum ada usaha. Tambahkan usaha dan tunggu verifikasi admin DAK terlebih dahulu.</p>
@else
    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Pilih usaha">
        @foreach ($daftar as $b)
            <a href="{{ route($rute, ['usaha' => $b->id]) }}" @if ($b->is($usaha)) aria-current="true" @endif @class([
                'flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold',
                'border-purple-900 bg-purple-50 text-purple-900' => $b->is($usaha),
                'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => ! $b->is($usaha),
            ])>{{ $b->nama_usaha }} @if ($b->status_verifikasi !== 'approved')<x-ui.status :status="$b->status_verifikasi" />@endif</a>
        @endforeach
    </nav>
    @if ($terkunci)
        <p class="mb-4 flex items-start gap-2 rounded-xl bg-amber-50 p-3 text-sm text-amber-900"><x-icon name="lock" class="mt-0.5 size-4 shrink-0" /> <span><b>Hanya bisa dilihat.</b> {{ $terkunci }}</span></p>
    @endif
@endif
