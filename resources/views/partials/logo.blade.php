{{-- Letakkan logo resmi di public/images/logo-amikom.png. Jika belum ada, tampil ikon pengganti. --}}
@if (file_exists(public_path('images/logo-amikom.png')))
    <img src="{{ asset('images/logo-amikom.png') }}" alt="Logo AMIKOM" class="size-8 rounded-lg object-contain">
@else
    <span class="grid size-8 place-items-center rounded-lg bg-purple-900 text-white">
        <x-icon name="graduation-cap" class="size-4.5" />
    </span>
@endif
