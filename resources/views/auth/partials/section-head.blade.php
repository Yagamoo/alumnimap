{{-- Judul bagian form: $ikon, $judul, $sub, $langkah (mis. "Langkah 1 dari 3"), $warnaLangkah ('emerald'|'purple'), $solid (bool) --}}
<div class="flex items-start justify-between gap-4">
    <div class="flex items-start gap-3">
        <span @class([
            'grid size-8 shrink-0 place-items-center rounded-lg',
            'bg-purple-900 text-white' => $solid ?? false,
            'bg-purple-100 text-purple-800' => ! ($solid ?? false),
        ])>
            <x-icon :name="$ikon" class="size-4" />
        </span>
        <div>
            <h2 class="text-xl font-semibold text-slate-900">{{ $judul }}</h2>
            <p class="text-sm text-slate-500">{{ $sub }}</p>
        </div>
    </div>
    @isset($langkah)
        <span @class([
            'shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold',
            'bg-emerald-50 text-emerald-700' => ($warnaLangkah ?? 'emerald') === 'emerald',
            'bg-purple-50 text-purple-800' => ($warnaLangkah ?? 'emerald') === 'purple',
        ])>{{ $langkah }}</span>
    @endisset
</div>
