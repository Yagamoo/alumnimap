{{-- Satu seri batang. Angkanya juga ada di teks alternatif; halaman yang memakainya menyediakan tabel lengkap. --}}
@props(['judul', 'titik', 'satuan', 'dari', 'sampai'])
@php
    $n = count($titik);
    $nilai = array_column($titik, 'nilai');
    $maks = max($nilai);
    $puncak = $titik[array_search($maks, $nilai, true)]['label'];
    $langkah = (int) ceil($n / 6); // paling banyak 6 label sumbu, dihitung dari yang terbaru
    $angka = fn (int $a) => number_format($a, 0, ',', '.');
@endphp
@if (! $maks)
    <p class="grid h-44 place-items-center text-center text-sm text-slate-500">Belum ada {{ \Illuminate\Support\Str::lower($judul) }} dalam rentang ini.</p>
@else
    <div x-data="{ isi: '' }" @mouseleave="isi = ''">
        <p class="mb-2 text-xs text-slate-500" aria-hidden="true"><span x-show="! isi">Tertinggi <b class="text-slate-900">{{ $angka($maks) }}</b> pada {{ $puncak }}</span><b x-show="isi" x-cloak x-text="isi" class="text-slate-900"></b></p>
        <div role="img" aria-label="{{ $judul }} per {{ $satuan }}, {{ $dari }} sampai {{ $sampai }}. Total {{ $angka(array_sum($nilai)) }}, tertinggi {{ $angka($maks) }} pada {{ $puncak }}.">
            <div class="flex h-32 border-b border-slate-300">
                @foreach ($titik as $t)
                    <div class="group flex min-w-0 flex-1 items-end justify-center px-px" @mouseenter="isi = $el.dataset.isi" @click="isi = $el.dataset.isi" data-isi="{{ $t['label'] }}: {{ $angka($t['nilai']) }}">
                        @if ($t['nilai'])<div class="w-full max-w-6 rounded-t bg-purple-800 group-hover:bg-purple-600" style="height: {{ max(2, round($t['nilai'] / $maks * 100, 1)) }}%"></div>@endif
                    </div>
                @endforeach
            </div>
            <div class="mt-1 flex h-4 text-[11px] text-slate-500">
                @foreach ($titik as $i => $t)
                    <span class="flex min-w-0 flex-1 justify-center whitespace-nowrap">@if (($n - 1 - $i) % $langkah === 0)<span>{{ $satuan === 'bulan' ? \Illuminate\Support\Str::before($t['label'], ' ') : $t['label'] }}</span>@endif</span>
                @endforeach
            </div>
        </div>
    </div>
@endif
