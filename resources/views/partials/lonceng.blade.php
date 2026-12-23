@php $belumDibaca = auth()->user()->notifikasi()->whereNull('dibaca_at')->count(); @endphp
<a href="{{ route('notifikasi.index') }}" data-notifikasi="{{ $belumDibaca }}" aria-label="Notifikasi, {{ $belumDibaca }} belum dibaca" class="relative grid size-10 shrink-0 place-items-center rounded-full text-slate-700 hover:bg-slate-100">
    <x-icon name="bell" class="size-5" />
    @if ($belumDibaca)<span class="absolute right-0 top-0 grid h-5 min-w-5 place-items-center rounded-full bg-purple-900 px-1 text-[11px] font-bold text-white">{{ $belumDibaca > 99 ? '99+' : $belumDibaca }}</span>@endif
</a>
