{{-- Pengalih tipe akun di atas form registrasi. $aktif: 'alumni' | 'masyarakat' --}}
<div class="inline-flex rounded-full bg-slate-100 p-1 text-sm font-semibold" role="tablist" aria-label="Jenis akun">
    @foreach (['alumni' => ['graduation-cap', 'Alumni AMIKOM'], 'masyarakat' => ['users', 'Masyarakat Umum']] as $tipe => [$ikon, $label])
        <a href="{{ route('register.'.$tipe) }}" role="tab" aria-selected="{{ $aktif === $tipe ? 'true' : 'false' }}"
           @class([
               'inline-flex items-center gap-2 rounded-full px-4 py-2 transition',
               'bg-white text-purple-900 shadow-sm' => $aktif === $tipe,
               'text-slate-500 hover:text-slate-800' => $aktif !== $tipe,
           ])>
            <x-icon :name="$ikon" class="size-4" /> {{ $label }}
        </a>
    @endforeach
</div>
