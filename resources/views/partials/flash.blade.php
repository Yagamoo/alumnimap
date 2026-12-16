@foreach (['success' => ['circle-check', 'border-emerald-200 bg-emerald-50 text-emerald-800'], 'info' => ['info', 'border-purple-200 bg-purple-50 text-purple-900'], 'error' => ['alert', 'border-red-200 bg-red-50 text-red-800']] as $key => [$ikon, $warna])
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)" x-transition
             class="fixed inset-x-4 top-20 z-50 mx-auto max-w-lg sm:inset-x-auto sm:right-6 sm:mx-0" role="status">
            <div class="flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm font-medium shadow-lg shadow-slate-900/5 {{ $warna }}">
                <x-icon :name="$ikon" class="mt-0.5 size-5 shrink-0" />
                <p class="flex-1">{{ session($key) }}</p>
                <button type="button" @click="show = false" class="opacity-60 hover:opacity-100" aria-label="Tutup">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        </div>
    @endif
@endforeach
