@props(['label', 'nilai', 'ikon' => 'grid', 'warna' => 'purple', 'catatan' => null, 'href' => null])
@php
    $w = ['purple' => 'bg-purple-50 text-purple-800', 'amber' => 'bg-amber-50 text-amber-700', 'emerald' => 'bg-emerald-50 text-emerald-700', 'red' => 'bg-red-50 text-red-700', 'blue' => 'bg-blue-50 text-blue-700'][$warna] ?? 'bg-purple-50 text-purple-800';
@endphp
<{{ $href ? 'a href='.$href : 'div' }} {{ $attributes->class(['block rounded-2xl border border-slate-200 bg-white p-5', 'transition hover:border-purple-300' => $href]) }}>
    <div class="flex items-center justify-between">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
        <span class="grid size-9 place-items-center rounded-xl {{ $w }}"><x-icon :name="$ikon" class="size-4.5" /></span>
    </div>
    <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">{{ $nilai }}</p>
    @if ($catatan)<p class="mt-1 text-xs text-slate-500">{{ $catatan }}</p>@endif
</{{ $href ? 'a' : 'div' }}>
