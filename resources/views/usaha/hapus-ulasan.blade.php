{{-- Hanya untuk admin. Dialognya dibuka lagi jika alasan ulasan ini ditolak saat validasi. --}}
@php $gagal = $errors->has('alasan') && (string) (is_array(old('ulasan_id')) ? '' : old('ulasan_id')) === (string) $u->id; @endphp
<div x-data="{ hapus: @js($gagal) }" class="mt-2">
    <button type="button" @click="hapus = true; $nextTick(() => $refs.alasan.focus())" class="text-xs font-bold text-red-700" aria-label="Hapus ulasan dari {{ $u->nama_pengulas }}">Hapus ulasan</button>
    <div x-show="hapus" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="hapus-ulasan-{{ $u->id }}" @keydown.escape.window="hapus = false">
        <form method="POST" action="{{ route('admin.ulasan.hapus', $u) }}" @click.outside="hapus = false" class="w-full max-w-sm space-y-3 rounded-2xl bg-white p-6">
            @csrf @method('DELETE')
            <input type="hidden" name="ulasan_id" value="{{ $u->id }}">
            <h2 id="hapus-ulasan-{{ $u->id }}" class="text-lg font-bold text-slate-900">Hapus ulasan ini?</h2>
            <p class="break-words text-sm text-slate-600">Ulasan dari {{ $u->nama_pengulas }} dihapus permanen, dan rating usaha dihitung ulang. Isinya disimpan di Audit Log.</p>
            <div><label for="alasan-{{ $u->id }}" class="mb-1.5 block text-sm font-semibold text-slate-700">Alasan (dikirim ke penulis)</label>
                <textarea id="alasan-{{ $u->id }}" x-ref="alasan" name="alasan" rows="3" required minlength="5" maxlength="300" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">{{ $gagal && is_string(old('alasan')) ? old('alasan') : '' }}</textarea>
                @if ($gagal)<x-form.error name="alasan" />@endif</div>
            <div class="flex gap-2"><button type="button" @click="hapus = false" class="flex-1 rounded-full border border-slate-200 py-2.5 text-sm font-semibold">Batal</button>
                <button class="flex-1 rounded-full bg-red-600 py-2.5 text-sm font-bold text-white">Ya, Hapus</button></div>
        </form>
    </div>
</div>
