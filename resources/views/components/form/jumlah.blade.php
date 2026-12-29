{{-- Isian jumlah dengan tombol − dan +. Tanpa JavaScript, yang tampil adalah isian angka biasa. --}}
@props(['id', 'name' => 'jumlah', 'value' => 1, 'min' => 1, 'max', 'label', 'berlabel' => false, 'sebab' => 'sesuai stok'])
@php $tombol = 'grid size-9 shrink-0 place-items-center rounded-full text-purple-900 hover:bg-purple-50 aria-disabled:cursor-not-allowed aria-disabled:text-slate-400 aria-disabled:hover:bg-transparent'; @endphp
<div x-data="tombolJumlah(@js($sebab))" role="group" aria-label="{{ $label }}" {{ $attributes }}>
    <div class="inline-flex items-center rounded-full border border-slate-300 bg-white p-0.5">
        <button type="button" x-cloak @click="geser(-1)" :aria-disabled="diMin" aria-label="Kurangi {{ $label }}" class="{{ $tombol }}"><x-icon name="minus" class="size-4" /></button>
        <input id="{{ $id }}" x-ref="angka" type="number" name="{{ $name }}" value="{{ $value }}" min="{{ $min }}" max="{{ $max }}" step="1" required inputmode="numeric" @unless ($berlabel) aria-label="{{ $label }}" @endunless
               @input="ketik()" @change="selesai($event)" @disamakan="baca()" class="angka-polos h-9 w-16 rounded-full border-0 bg-transparent px-1 text-center text-sm font-semibold text-slate-900">
        <button type="button" x-cloak @click="geser(1)" :aria-disabled="diMaks" aria-label="Tambah {{ $label }}" class="{{ $tombol }}"><x-icon name="plus" class="size-4" /></button>
    </div>
    <p x-cloak x-show="pesan" x-text="pesan" role="status" class="mt-1 text-xs font-medium text-slate-600"></p>
    <span x-text="kabar" role="status" class="sr-only"></span>
</div>
