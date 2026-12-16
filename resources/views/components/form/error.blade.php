@props(['name'])
@error($name)
    <p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">
        <x-icon name="info" class="size-3.5 shrink-0" /> {{ $message }}
    </p>
@enderror
