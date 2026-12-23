@php
    $kartu = [
        ['store', 'text-purple-800', \App\Support\Statistik::format($stat['usaha']).' Usaha Alumni', 'Tersebar di '.$stat['provinsi'].' provinsi di Indonesia'],
        ['circle-check', 'text-emerald-700', 'Diperiksa Admin DAK', 'Alumni dan usahanya diverifikasi manual'],
        ['shopping-bag', 'text-purple-800', \App\Support\Statistik::format($stat['produk']).' Produk Aktif', 'Dari usaha yang sudah terverifikasi'],
    ];
@endphp
<div class="mt-6 grid gap-4 md:grid-cols-3">
    @foreach ($kartu as [$ikon, $warna, $judul, $desk])
        <div class="flex items-center gap-4 rounded-2xl border border-slate-100 bg-white/80 px-5 py-4">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-slate-50 {{ $warna }}">
                <x-icon :name="$ikon" class="size-5" />
            </span>
            <div>
                <p class="font-semibold text-slate-900">{{ $judul }}</p>
                <p class="text-sm text-slate-500">{{ $desk }}</p>
            </div>
        </div>
    @endforeach
</div>
