@props(['tabs', 'aktif', 'hitung' => []])
<div class="flex gap-1 overflow-x-auto border-b border-slate-200 no-scrollbar">
    @foreach ($tabs as $kunci => $label)
        <a href="{{ request()->fullUrlWithQuery(['tab' => $kunci, 'page' => null, 'pilih' => null]) }}" @class([
            'flex shrink-0 items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition',
            'border-purple-900 text-purple-900' => $aktif === $kunci,
            'border-transparent text-slate-500 hover:text-slate-800' => $aktif !== $kunci,
        ])>
            {{ $label }}
            @isset($hitung[$kunci])<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">{{ $hitung[$kunci] }}</span>@endisset
        </a>
    @endforeach
</div>
