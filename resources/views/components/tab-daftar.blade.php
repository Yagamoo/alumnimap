@props(['aktif' => 'alumni'])
<div class="inline-flex rounded-xl bg-neutral-100 p-1 text-[13px] font-semibold" role="tablist" aria-label="Jenis akun">
    <a href="{{ route('register.alumni') }}" role="tab" aria-selected="{{ $aktif === 'alumni' ? 'true' : 'false' }}"
       class="flex items-center gap-2 rounded-lg px-4 py-2 {{ $aktif === 'alumni' ? 'bg-white text-brand shadow-sm' : 'text-neutral-500 hover:text-neutral-800' }}">
        <x-icon name="graduation" class="size-4" /> Alumni AMIKOM
    </a>
    <a href="{{ route('register.masyarakat') }}" role="tab" aria-selected="{{ $aktif === 'masyarakat' ? 'true' : 'false' }}"
       class="flex items-center gap-2 rounded-lg px-4 py-2 {{ $aktif === 'masyarakat' ? 'bg-white text-brand shadow-sm' : 'text-neutral-500 hover:text-neutral-800' }}">
        <x-icon name="users" class="size-4" /> Masyarakat Umum
    </a>
</div>
