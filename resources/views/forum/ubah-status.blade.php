{{-- Hanya untuk penulis. Menutup memakai konfirmasi, membuka kembali tidak. --}}
<div class="mt-6 border-t border-slate-100 pt-4" x-data="{ tutup: null }">
    @if ($post->terbuka())
        <p class="mb-2 text-sm font-semibold text-slate-700">Tandai postingan ini</p>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="tutup = 'bermitra'; $nextTick(() => $refs.batal.focus())" class="rounded-full border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700">Sudah menemukan mitra</button>
            <button type="button" @click="tutup = 'selesai'; $nextTick(() => $refs.batal.focus())" class="rounded-full border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700">Sudah selesai</button>
        </div>
        <div x-show="tutup" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="judul-tutup" @keydown.escape.window="tutup = null">
            <form method="POST" action="{{ route('forum.status', $post) }}" @click.outside="tutup = null" class="w-full max-w-sm space-y-3 rounded-2xl bg-white p-6">
                @csrf
                <input type="hidden" name="status_post" :value="tutup">
                <h2 id="judul-tutup" class="text-lg font-bold text-slate-900">Tutup postingan ini?</h2>
                <p class="text-sm text-slate-600">Postingan ditandai <b x-text="tutup === 'bermitra' ? 'Sudah Bermitra' : 'Selesai'"></b>. Orang lain masih bisa membacanya, tetapi tombol WhatsApp-nya hilang. Anda bisa membukanya kembali.</p>
                <div class="flex gap-2"><button type="button" x-ref="batal" @click="tutup = null" class="flex-1 rounded-full border border-slate-200 py-2.5 text-sm font-semibold">Batal</button>
                    <button class="flex-1 rounded-full bg-purple-900 py-2.5 text-sm font-bold text-white">Ya, Tutup</button></div>
            </form>
        </div>
    @else
        <form method="POST" action="{{ route('forum.status', $post) }}" class="flex flex-wrap items-center gap-3">
            @csrf
            <input type="hidden" name="status_post" value="terbuka">
            <button class="rounded-full border border-purple-200 px-4 py-2 text-xs font-bold text-purple-900">Buka Kembali</button>
            <span class="text-xs text-slate-500">Tombol WhatsApp untuk pembaca akan tampil lagi.</span>
        </form>
    @endif
    <x-form.error name="status_post" />
</div>
