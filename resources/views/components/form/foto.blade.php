{{-- Kotak unggah foto. Tanpa JavaScript, yang tampil adalah input berkas biasa. Perilakunya di resources/js/foto.js. --}}
@props(['id', 'name', 'label', 'maks' => 1, 'tersimpan' => 0, 'mb' => 2, 'format' => ['jpg', 'jpeg', 'png'], 'ganti' => false, 'hapus' => null])
@php
    $kolom = rtrim($name, '[]');
    $aturan = strtoupper(implode(', ', array_diff($format, ['jpeg']))).', maksimal '.$mb.' MB'.($ganti ? '' : ' per foto');
    $pesan = [...$errors->get($kolom), ...collect($errors->get("$kolom.*"))->flatten()->all()];
@endphp
<div class="relative" x-data="unggahFoto(@js(compact('maks', 'tersimpan', 'mb', 'format', 'ganti', 'hapus')))">
    <label for="{{ $id }}" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</label>
    <input id="{{ $id }}" x-ref="input" type="file" name="{{ $name }}" @if (! $ganti) multiple @endif accept="{{ collect($format)->map(fn ($f) => ".$f")->implode(',') }}"
           @change="tambah($event.target.files)" class="block w-full text-sm">
    <div x-cloak role="group" aria-label="{{ $label }}" @dragover.window.prevent @drop.window.prevent
         @dragover.prevent="seret = true" @dragleave="seret = $el.contains($event.relatedTarget)" @drop.prevent="seret = false; tambah($event.dataTransfer.files)"
         :class="seret ? 'border-purple-700 bg-purple-50' : 'border-slate-300 bg-slate-50'" class="rounded-xl border-2 border-dashed p-4 text-center">
        <x-icon name="upload-cloud" class="mx-auto size-7 text-purple-800" />
        <p class="mt-1 text-sm text-slate-600">Tarik foto ke sini, atau</p>
        <button type="button" x-ref="pilih" @click="$refs.input.click()" aria-describedby="{{ $id }}-aturan" class="mt-2 rounded-full border border-purple-300 bg-white px-5 py-2 text-sm font-bold text-purple-900">Pilih File</button>
        <p id="{{ $id }}-aturan" class="mt-2 text-xs text-slate-500">{{ $aturan }}.@unless ($ganti) Maksimal {{ $maks }} foto{{ $tersimpan ? ', termasuk yang sudah tersimpan' : '' }}. <span x-text="`Bisa menambah ${Math.max(0, sisa - daftar.length)} foto lagi.`"></span>@endunless</p>
        <ul x-ref="pratinjau" x-show="daftar.length" class="mt-3 flex flex-wrap justify-center gap-3">
            <template x-for="(f, i) in daftar" :key="f.id">
                <li class="w-24">
                    <img :src="f.url" :alt="`Pratinjau foto ${i + 1}`" class="aspect-square w-full rounded-xl border border-slate-200 bg-white object-cover">
                    <p class="mt-1 truncate text-[11px] text-slate-600" :title="f.berkas.name" x-text="f.berkas.name"></p>
                    <p class="text-[11px] text-slate-500" x-text="ukuran(f.berkas)"></p>
                    <button type="button" @click="batal(f.id)" :aria-label="`Batalkan foto ${i + 1}, ${f.berkas.name}`" class="mt-0.5 rounded-full px-3 py-1 text-xs font-bold text-red-700">Batalkan</button>
                </li>
            </template>
        </ul>
        <p x-show="periksa" class="mt-2 text-xs font-semibold text-slate-600">Memeriksa foto…</p>
    </div>
    <p x-text="kabar" role="status" class="sr-only"></p>
    <div role="alert"><template x-for="(g, i) in galat" :key="i"><p class="mt-1.5 break-words text-xs font-medium text-red-600" x-text="g"></p></template></div>
    @foreach (array_unique($pesan) as $p)<p class="mt-1.5 text-xs font-medium text-red-600">{{ $p }}</p>@endforeach
    @if ($errors->any())<p class="mt-1.5 text-xs text-slate-600">Jika tadi memilih foto, pilih lagi sebelum mengirim.</p>@endif
</div>
