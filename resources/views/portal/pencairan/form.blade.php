{{-- Dua langkah: isian, lalu ringkasan dan kata sandi. Semua aturan diperiksa lagi di server. --}}
@php
    $kelas = 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-100';
    $label = 'block text-sm font-semibold text-slate-800';
    $awal = [
        'langkah' => 1, 'jumlah' => (string) old('jumlah', ''), 'bank' => old('nama_bank', ''), 'bankLain' => old('bank_lain', ''),
        'nomor' => '', 'nama' => old('nama_pemilik', ''), 'lama' => $terakhir && ! $errors->has('rekening_dari') && (! old('jumlah') || old('rekening_dari')),
    ];
@endphp
<form method="POST" action="{{ route('portal.pencairan.store', $usaha) }}" class="mt-4 rounded-2xl border border-slate-200 bg-white p-5"
      x-data="formPencairan(@js($awal))"
      @submit="if (langkah === 1) { $event.preventDefault(); langkah = 2; $nextTick(() => $refs.sandi.focus()) }">
    @csrf
    <h2 class="text-lg font-bold text-slate-900">Ajukan pencairan</h2>
    @if ($errors->any())
        <div role="alert" class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $galat)<p>{{ $galat }}</p>@endforeach
            @unless ($errors->has('nomor_rekening'))<p class="mt-1">Demi keamanan, nomor rekening baru dan kata sandi harus diisi lagi.</p>@endunless</div>
    @endif

    {{-- Tanpa JavaScript tidak ada ringkasan, jadi kata sandi dan tombol kirim langsung ditampilkan. --}}
    <noscript><style>#langkah-kirim { display: block !important; } .perlu-js { display: none !important; }</style></noscript>
    <div x-show="langkah === 1" class="mt-4 space-y-4">
        <div>
            <label for="jumlah" class="{{ $label }}">Jumlah (Rp)</label>
            <div class="flex gap-2">
                <input id="jumlah" name="jumlah" value="{{ $awal['jumlah'] }}" x-model="jumlah" x-uang="{ min: 1, max: 99999999999 }" required inputmode="numeric" pattern="[0-9]*" title="Angka saja, tanpa titik" autocomplete="off" class="{{ $kelas }} min-w-0">
                <button type="button" @click="jumlah = '{{ number_format($saldo->tersedia, 0, ',', '.') }}'" class="perlu-js mt-1 shrink-0 rounded-xl border border-purple-300 px-4 text-sm font-semibold text-purple-900">Tarik Semua</button>
            </div>
            <p class="mt-1 text-xs text-slate-500"><span class="perlu-js"><span x-text="rp(jumlah)" class="font-semibold text-slate-700"></span> dari saldo</span> {{ $R($saldo->tersedia) }} tersedia. Minimal {{ $R(config('pencairan.minimal')) }}, kecuali menarik semua.</p>
        </div>

        @if ($terakhir)
            <fieldset class="space-y-2"><legend class="{{ $label }}">Rekening tujuan</legend>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-300 p-3 text-sm has-checked:border-purple-600 has-checked:bg-purple-50">
                    <input type="radio" name="rekening_dari" value="{{ $terakhir->id }}" :checked="lama" @change="lama = true" class="mt-0.5 accent-purple-800">
                    <span class="min-w-0 break-words"><b class="block text-slate-900">Rekening terakhir</b>{{ $terakhir->nama_bank }} · {{ $terakhir->nomorSamar() }} · {{ $terakhir->nama_pemilik }}</span></label>
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 p-3 text-sm has-checked:border-purple-600 has-checked:bg-purple-50">
                    <input type="radio" name="rekening_dari" value="" :checked="! lama" @change="lama = false" class="accent-purple-800"><b class="text-slate-900">Rekening lain</b></label>
            </fieldset>
        @endif

        <fieldset x-show="! lama" :disabled="lama" class="grid gap-4 sm:grid-cols-2">
            <div><label for="nama_bank" class="{{ $label }}">Bank atau dompet digital</label>
                <select id="nama_bank" name="nama_bank" x-model="bank" required class="{{ $kelas }}"><option value="">Pilih</option>
                    @foreach (config('pencairan.bank') as $jenis => $nama)<optgroup label="{{ $jenis }}">@foreach ($nama as $n)<option>{{ $n }}</option>@endforeach</optgroup>@endforeach
                    <option>Lainnya</option></select></div>
            <div x-show="bank === 'Lainnya'"><label for="bank_lain" class="{{ $label }}">Nama bank lainnya</label>
                <input id="bank_lain" name="bank_lain" x-model="bankLain" :required="bank === 'Lainnya' && ! lama" maxlength="100" class="{{ $kelas }}"></div>
            <div><label for="nomor_rekening" class="{{ $label }}">Nomor rekening atau nomor akun</label>
                <input id="nomor_rekening" name="nomor_rekening" x-model="nomor" inputmode="numeric" pattern="[0-9]{5,30}" title="5 sampai 30 digit, angka saja" required autocomplete="off" class="{{ $kelas }}"></div>
            <div><label for="nama_pemilik" class="{{ $label }}">Nama pemilik rekening</label>
                <input id="nama_pemilik" name="nama_pemilik" x-model="nama" required maxlength="150" autocomplete="off" class="{{ $kelas }}"></div>
        </fieldset>
        <button class="perlu-js w-full rounded-full bg-purple-900 px-6 py-3 text-sm font-bold text-white sm:w-auto">Periksa Ringkasan</button>
    </div>

    <div id="langkah-kirim" x-show="langkah === 2" x-cloak class="mt-4 space-y-4">
        <dl class="perlu-js space-y-2 rounded-xl bg-slate-50 p-4 text-sm">
            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Jumlah</dt><dd class="font-bold text-slate-900" x-text="rp(jumlah)"></dd></div>
            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Bank</dt><dd class="min-w-0 break-words font-semibold text-slate-900" x-text="lama ? @js($terakhir?->nama_bank) : (bank === 'Lainnya' ? bankLain : bank)"></dd></div>
            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Nomor rekening</dt><dd class="min-w-0 break-all font-semibold text-slate-900" x-text="lama ? @js($terakhir?->nomorSamar()) : nomor"></dd></div>
            <div class="flex flex-wrap justify-between gap-x-4"><dt class="text-slate-500">Nama pemilik</dt><dd class="min-w-0 break-words font-semibold text-slate-900" x-text="lama ? @js($terakhir?->nama_pemilik) : nama"></dd></div>
        </dl>
        <p class="text-sm text-slate-600">Pastikan rekeningnya benar. Dana yang terkirim ke rekening salah tidak bisa ditarik lewat aplikasi.</p>
        <div><label for="password" class="{{ $label }}">Kata sandi akun Anda</label>
            <input id="password" name="password" type="password" x-ref="sandi" :required="langkah === 2" autocomplete="current-password" class="{{ $kelas }}"></div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="langkah = 1" class="perlu-js rounded-full border border-slate-300 px-6 py-3 text-sm font-semibold">Ubah</button>
            <button class="rounded-full bg-purple-900 px-6 py-3 text-sm font-bold text-white">Kirim Pengajuan</button></div>
    </div>
</form>
