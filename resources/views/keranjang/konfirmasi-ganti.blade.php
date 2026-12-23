{{-- Satu keranjang untuk satu usaha. Keputusannya tetap diperiksa di server lewat isian "ganti". --}}
<div x-data="{ buka: true }" x-show="buka" @keydown.escape.window="buka = false" class="fixed inset-0 z-50 grid place-items-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="judul-ganti">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <h2 id="judul-ganti" class="text-lg font-bold text-slate-900">Kosongkan keranjang lama?</h2>
        <p class="mt-2 break-words text-sm text-slate-600">Keranjang Anda berisi barang dari <b>{{ $k['usaha_lama'] }}</b>. Satu pesanan hanya untuk satu usaha. Untuk menambahkan <b>{{ $k['nama_produk'] }}</b> ({{ $k['jumlah'] }}) dari <b>{{ $k['usaha_baru'] }}</b>, isi keranjang lama harus dikosongkan.</p>
        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <button type="button" @click="buka = false" class="rounded-full border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700">Batal</button>
            <form method="POST" action="{{ route('keranjang.tambah', $k['produk_id']) }}">
                @csrf
                <input type="hidden" name="jumlah" value="{{ $k['jumlah'] }}">
                <input type="hidden" name="ganti" value="1">
                <button class="rounded-full bg-purple-900 px-5 py-2.5 text-sm font-bold text-white">Kosongkan dan Tambahkan</button>
            </form>
        </div>
    </div>
</div>
