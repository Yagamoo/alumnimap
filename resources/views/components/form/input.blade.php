@props([
    'name',
    'label',
    'icon' => null,
    'type' => 'text',
    'placeholder' => '',
    'hint' => null,
    'hintClass' => 'text-slate-500',
    'required' => false,
    'help' => null,
])
@php $invalid = $errors->has($name); @endphp
<div>
    <div class="mb-2 flex items-center justify-between gap-3">
        <label for="{{ $name }}" class="text-sm font-semibold text-slate-800">
            {{ $label }}@if ($required)<span class="text-red-500"> *</span>@endif
        </label>
        @if ($hint)
            <span class="text-right text-xs {{ $hintClass }}">{{ $hint }}</span>
        @endif
    </div>
    <div class="relative">
        @if ($icon)
            <x-icon :name="$icon" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-400" />
        @endif
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" placeholder="{{ $placeholder }}"
               @if ($type !== 'password') value="{{ old($name) }}" @endif
               @if ($required) required @endif
               @if ($invalid) aria-invalid="true" @endif
               {{ $attributes->class([
                   'w-full rounded-xl border bg-slate-100 py-3.5 pr-4 text-[15px] text-slate-900 placeholder:text-slate-400 transition',
                   'focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-100 focus:border-purple-400',
                   'pl-12' => $icon,
                   'pl-4' => ! $icon,
                   'border-red-300 bg-red-50/40' => $invalid,
                   'border-transparent' => ! $invalid,
               ]) }}>
        {{ $slot }}
    </div>
    @if ($help)
        <p class="mt-1.5 text-xs text-slate-500">{{ $help }}</p>
    @endif
    <x-form.error :name="$name" />
</div>
