<x-layouts.app :title="$judul">
    <section class="mx-auto flex max-w-xl flex-col items-center px-6 py-28 text-center">
        <span class="grid size-14 place-items-center rounded-2xl bg-purple-100 text-brand"><x-icon name="clock" class="size-7" /></span>
        <h1 class="mt-6 text-3xl font-extrabold tracking-tight">{{ $judul }}</h1>
        <p class="mt-3 text-neutral-500">Halaman ini sedang disiapkan dan akan hadir di sprint berikutnya.</p>
        <a href="{{ route('beranda') }}" class="btn-primary mt-8">Kembali ke Beranda</a>
    </section>
</x-layouts.app>
