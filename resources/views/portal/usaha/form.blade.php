@extends('layouts.portal')
@php
    $edit = $usaha->exists;
    $olehAdmin = $olehAdmin ?? false;
    $v = fn ($k, $d = null) => old($k, $usaha->{$k} ?? $d);
    $langkahError = collect([
        1 => ['nama_usaha', 'bentuk_usaha', 'category_id', 'tahun_berdiri', 'jumlah_karyawan', 'slogan', 'deskripsi', 'tags', 'logo', 'foto_sampul', 'galeri'],
        2 => ['provinsi', 'kota_kabupaten', 'kecamatan', 'kode_pos', 'alamat_lengkap', 'latitude', 'longitude', 'radius_layanan_km'],
        3 => ['kontak_bisnis', 'email_bisnis', 'link_website_sosmed', 'instagram', 'jadwal'],
        4 => ['nomor_nib', 'file_nib'],
    ])->map(fn ($kolom) => collect($kolom)->contains(fn ($k) => $errors->has($k) || $errors->has("$k.*")))->filter()->keys()->first() ?? 1;

    $jadwalLama = old('jadwal', $usaha->jadwal_operasional ?? []);
    $jadwal = [];
    foreach (config('amikom.hari') as $h => $label) {
        $j = $jadwalLama[$h] ?? null;
        $default = ! in_array($h, ['sabtu', 'minggu']);
        $jadwal[$h] = [
            'label' => $label,
            'aktif' => $j ? (bool) ($j['aktif'] ?? ! empty($j['buka'])) : ($jadwalLama ? false : $default),
            'buka' => $j['buka'] ?? '09:00',
            'tutup' => $j['tutup'] ?? '17:00',
        ];
    }
    $konfig = [
        'langkah' => $langkahError,
        'nama' => (string) $v('nama_usaha', ''),
        'lat' => $v('latitude') !== null ? (float) $v('latitude') : null,
        'lng' => $v('longitude') !== null ? (float) $v('longitude') : null,
        'radius' => (int) $v('radius_layanan_km', 25),
        'tags' => collect(old('tags', $usaha->tags ?? []))->when(is_string(old('tags')), fn ($c) => collect(explode(',', old('tags'))))->values()->all(),
        'jadwal' => $jadwal,
        'deskripsi' => (string) $v('deskripsi', ''),
        'kampus' => config('amikom.kampus'),
    ];
    $stepLabel = [1 => 'Identitas', 2 => 'Lokasi & Peta GIS', 3 => 'Kontak', 4 => 'Legalitas'];
    $input = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-purple-700 focus:ring-purple-700';
    $label = 'mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500';
@endphp
@section('title', $edit ? 'Ubah Usaha' : 'Tambah Usaha')
@section('content')
<div class="mb-5">
    <a href="{{ $olehAdmin ? route('admin.data.index', ['tab' => 'usaha']) : route('portal.usaha.index') }}" class="text-xs font-semibold text-purple-800">← Kembali ke daftar</a>
    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ $edit ? 'Ubah Data Usaha' : 'Daftarkan Usaha Baru' }}</h1>
    @if ($olehAdmin)
        <p class="mt-2 rounded-xl bg-purple-50 p-3 text-sm text-purple-900">Perubahan oleh admin langsung berlaku tanpa verifikasi ulang. Kolom yang berubah dicatat di audit log.</p>
    @elseif ($edit && $usaha->status_verifikasi === 'approved')
        <p class="mt-2 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Mengubah <b>nama usaha, titik peta, atau NIB</b> akan mengembalikan usaha ke status <i>Menunggu Verifikasi</i> dan menyembunyikannya dari peta sampai disetujui lagi.</p>
    @endif
    @if ($edit && $usaha->status_verifikasi === 'rejected' && $usaha->alasan_penolakan)
        <p class="mt-2 rounded-xl bg-red-50 p-3 text-sm text-red-800"><b>Catatan kurator:</b> {{ $usaha->alasan_penolakan }}</p>
    @endif
</div>

@if ($errors->any())
    <div class="mb-4 rounded-xl bg-red-50 p-4 text-sm text-red-800"><b>Periksa kembali isian Anda:</b>
        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" enctype="multipart/form-data" x-data="usahaForm(@js($konfig))" @invalid.capture="keIsianSalah($event)"
      action="{{ $olehAdmin ? route('admin.data.usaha.update', $usaha) : ($edit ? route('portal.usaha.update', $usaha) : route('portal.usaha.store')) }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    @csrf
    @if ($edit) @method('PUT') @endif

    <div class="space-y-5 lg:col-span-2">
        {{-- Penunjuk langkah --}}
        <ol class="flex gap-2 overflow-x-auto no-scrollbar">
            @foreach ($stepLabel as $i => $nama)
                <li class="flex-1">
                    <button type="button" @click="langkah = {{ $i }}" class="flex w-full items-center gap-2 rounded-xl border px-3 py-2.5 text-left text-sm font-semibold transition"
                            :class="langkah === {{ $i }} ? 'border-purple-900 bg-purple-900 text-white' : 'border-slate-200 bg-white text-slate-600'">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold" :class="langkah === {{ $i }} ? 'bg-white/20' : 'bg-slate-100'">{{ $i }}</span>
                        <span class="truncate">{{ $nama }}</span>
                    </button>
                </li>
            @endforeach
        </ol>

        {{-- Langkah 1: Identitas --}}
        <section x-show="langkah === 1" data-langkah="1" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
            <div><label class="{{ $label }}" for="nama_usaha">Nama Usaha *</label>
                <input id="nama_usaha" name="nama_usaha" value="{{ $v('nama_usaha') }}" required maxlength="150" class="{{ $input }}" x-model="nama"></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="{{ $label }}" for="bentuk_usaha">Bentuk Usaha</label>
                    <select id="bentuk_usaha" name="bentuk_usaha" class="{{ $input }}"><option value="">Pilih…</option>
                        @foreach (config('amikom.bentuk_usaha') as $k => $t)<option value="{{ $k }}" @selected($v('bentuk_usaha') === $k)>{{ $k }} — {{ $t }}</option>@endforeach</select></div>
                <div><label class="{{ $label }}" for="category_id">Klaster Industri *</label>
                    <select id="category_id" name="category_id" required class="{{ $input }}"><option value="">Pilih…</option>
                        @foreach ($klaster as $k)<option value="{{ $k->id }}" @selected((int) $v('category_id') === $k->id)>{{ $k->nama_kategori }}</option>@endforeach</select></div>
                <div><label class="{{ $label }}" for="tahun_berdiri">Tahun Berdiri</label>
                    <input id="tahun_berdiri" type="number" name="tahun_berdiri" value="{{ $v('tahun_berdiri') }}" min="1990" max="{{ date('Y') }}" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="jumlah_karyawan">Jumlah Karyawan</label>
                    <select id="jumlah_karyawan" name="jumlah_karyawan" class="{{ $input }}"><option value="">Pilih…</option>
                        @foreach (config('amikom.jumlah_karyawan') as $k => $t)<option value="{{ $k }}" @selected($v('jumlah_karyawan') === $k)>{{ $t }}</option>@endforeach</select></div>
            </div>
            <div><label class="{{ $label }}" for="slogan">Slogan</label><input id="slogan" name="slogan" value="{{ $v('slogan') }}" maxlength="150" class="{{ $input }}"></div>
            <div><label class="{{ $label }}" for="deskripsi">Deskripsi Usaha</label>
                <textarea id="deskripsi" name="deskripsi" rows="5" maxlength="2000" x-model="deskripsi" class="{{ $input }}"></textarea>
                <p class="mt-1 text-right text-xs text-slate-500"><span x-text="deskripsi.length"></span>/2000 · minimal 30 karakter untuk diajukan</p></div>

            <div>
                <label class="{{ $label }}">Tag Layanan (maks. 8)</label>
                <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 p-2">
                    <template x-for="(t, i) in tags" :key="t"><span class="inline-flex items-center gap-1 rounded-full bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-900">#<span x-text="t"></span>
                        <button type="button" @click="tags.splice(i, 1)" aria-label="Hapus tag">×</button></span></template>
                    <input type="text" x-model="tagBaru" aria-label="Tambah tag" @keydown.enter.prevent="tambahTag()" @keydown.comma.prevent="tambahTag()" @blur="tambahTag()" placeholder="Ketik lalu Enter" class="min-w-32 flex-1 border-0 p-1 text-sm focus:ring-0">
                </div>
                <input type="hidden" name="tags" :value="tags.join(',')">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    @if ($usaha->logoUrl())<div class="mb-2 flex items-center gap-3"><img src="{{ $usaha->logoUrl() }}" alt="Logo saat ini" class="size-16 rounded-xl object-cover"><p class="text-xs text-slate-500">Logo saat ini. Diganti jika Anda memilih foto baru.</p></div>@endif
                    <x-form.foto id="logo" name="logo" label="Logo" ganti :format="['jpg', 'jpeg', 'png', 'webp']" /></div>
                <div>
                    @if ($usaha->coverUrl())<div class="mb-2 flex items-center gap-3"><img src="{{ $usaha->coverUrl() }}" alt="Sampul saat ini" class="h-16 max-w-32 rounded-xl object-cover"><p class="text-xs text-slate-500">Sampul saat ini. Diganti jika Anda memilih foto baru.</p></div>@endif
                    <x-form.foto id="foto_sampul" name="foto_sampul" label="Foto Sampul" ganti :mb="3" /></div>
            </div>
            <div>
                @if ($galeriLama->isNotEmpty())
                    <fieldset class="mb-3"><legend class="{{ $label }}">Galeri Tersimpan</legend>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($galeriLama as $g)
                            <label class="relative"><img src="{{ $g['url'] }}" alt="Foto galeri {{ $loop->iteration }}" class="size-20 rounded-xl object-cover">
                                <span class="mt-1 flex items-center gap-1 text-xs text-slate-600"><input type="checkbox" name="hapus_galeri[]" value="{{ $g['path'] }}" @checked(in_array($g['path'], (array) old('hapus_galeri'), true))> Hapus</span></label>
                        @endforeach
                    </div></fieldset>
                @endif
                <x-form.foto id="galeri" name="galeri[]" label="Tambah Foto Galeri" :maks="\App\Models\Business::MAKS_GALERI" :tersimpan="count($usaha->galeri ?? [])" hapus="hapus_galeri[]" :format="['jpg', 'jpeg', 'png', 'webp']" />
            </div>
        </section>

        {{-- Langkah 2: Lokasi --}}
        <section x-show="langkah === 2" x-cloak class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="{{ $label }}" for="provinsi">Provinsi</label>
                    <select id="provinsi" name="provinsi" class="{{ $input }}"><option value="">Pilih…</option>
                        @foreach (config('amikom.provinsi') as $p)<option @selected($v('provinsi') === $p)>{{ $p }}</option>@endforeach</select></div>
                <div><label class="{{ $label }}" for="kota_kabupaten">Kota / Kabupaten</label><input id="kota_kabupaten" name="kota_kabupaten" value="{{ $v('kota_kabupaten') }}" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="kecamatan">Kecamatan</label><input id="kecamatan" name="kecamatan" value="{{ $v('kecamatan') }}" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="kode_pos">Kode Pos</label><input id="kode_pos" name="kode_pos" value="{{ $v('kode_pos') }}" inputmode="numeric" maxlength="5" class="{{ $input }}"></div>
            </div>
            <div><label class="{{ $label }}" for="alamat_lengkap">Alamat Lengkap</label><textarea id="alamat_lengkap" name="alamat_lengkap" rows="2" maxlength="500" class="{{ $input }}">{{ $v('alamat_lengkap') }}</textarea>
                <p class="mt-1 text-xs text-slate-500">10–500 karakter untuk diajukan.</p></div>

            <div>
                <div class="mb-1.5 flex items-center justify-between"><label class="{{ $label }} !mb-0">Titik Lokasi di Peta</label>
                    <button type="button" @click="gps()" class="inline-flex items-center gap-1 rounded-full bg-purple-50 px-3 py-1 text-xs font-bold text-purple-900"><x-icon name="crosshair" class="size-3.5" /> Gunakan lokasi saya</button></div>
                <div class="relative h-72 overflow-hidden rounded-xl border border-slate-200"><div x-ref="peta" class="size-full"></div></div>
                <p class="mt-1 text-xs text-slate-500">Klik peta atau geser pin untuk menentukan titik. <span x-show="gpsPesan" x-text="gpsPesan" class="font-semibold text-red-600"></span></p>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    <input name="latitude" aria-label="Latitude" x-model="lat" @change="geser()" placeholder="Latitude" class="{{ $input }}" inputmode="decimal">
                    <input name="longitude" aria-label="Longitude" x-model="lng" @change="geser()" placeholder="Longitude" class="{{ $input }}" inputmode="decimal">
                </div>
            </div>
            <div><label class="{{ $label }}">Radius Layanan: <span x-text="radius"></span> km</label>
                <input type="range" name="radius_layanan_km" aria-label="Radius layanan dalam km" min="1" max="100" x-model.number="radius" class="w-full accent-purple-900"></div>
        </section>

        {{-- Langkah 3: Kontak --}}
        <section x-show="langkah === 3" x-cloak class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="{{ $label }}" for="kontak_bisnis">WhatsApp Bisnis</label><input id="kontak_bisnis" name="kontak_bisnis" value="{{ is_array(old('kontak_bisnis')) ? '' : old('kontak_bisnis', \App\Support\Phone::tampil($usaha->kontak_bisnis)) }}" placeholder="0812 3456 7890" inputmode="tel" maxlength="25" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="email_bisnis">Email Bisnis</label><input id="email_bisnis" type="email" name="email_bisnis" value="{{ $v('email_bisnis') }}" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="link_website_sosmed">Website</label><input id="link_website_sosmed" name="link_website_sosmed" value="{{ $v('link_website_sosmed') }}" placeholder="https://" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="instagram">Instagram</label><input id="instagram" name="instagram" value="{{ $v('instagram') }}" placeholder="@username" class="{{ $input }}"></div>
            </div>
            <div>
                <label class="{{ $label }}">Jam Operasional</label>
                <div class="space-y-2">
                    <template x-for="(j, h) in jadwal" :key="h">
                        <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 px-3 py-2">
                            <label class="flex w-28 items-center gap-2 text-sm font-semibold text-slate-700">
                                <input type="checkbox" :name="`jadwal[${h}][aktif]`" value="1" x-model="j.aktif" class="rounded border-slate-300 text-purple-900"> <span x-text="j.label"></span></label>
                            <template x-if="j.aktif">
                                <div class="flex items-center gap-2 text-sm">
                                    <input type="time" :name="`jadwal[${h}][buka]`" :aria-label="`Jam buka ${j.label}`" x-model="j.buka" class="rounded-lg border-slate-200 px-2 py-1 text-sm"> –
                                    <input type="time" :name="`jadwal[${h}][tutup]`" :aria-label="`Jam tutup ${j.label}`" x-model="j.tutup" class="rounded-lg border-slate-200 px-2 py-1 text-sm"> WIB</div>
                            </template>
                            <span x-show="!j.aktif" class="text-xs text-slate-500">Tutup</span>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        {{-- Langkah 4: Legalitas --}}
        <section x-show="langkah === 4" x-cloak class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
            <div><label class="{{ $label }}" for="nomor_nib">Nomor Induk Berusaha (NIB) — opsional, 13 digit</label>
                <input id="nomor_nib" name="nomor_nib" value="{{ $v('nomor_nib') }}" inputmode="numeric" maxlength="13" class="{{ $input }} font-mono"></div>
            <p class="rounded-xl bg-purple-50 p-3 text-xs text-purple-900">NIB tidak wajib. Jika diisi, nomor dan berkasnya harus lengkap. Mengosongkan nomor NIB juga menghapus berkasnya.</p>
            <div><label class="{{ $label }}">Berkas NIB (PDF/JPG/PNG, maks. 4 MB)</label>
                @if ($usaha->file_nib)<p class="mb-2 text-xs text-emerald-700">✓ Berkas sudah terunggah. <a href="{{ route($olehAdmin ? 'admin.usaha.nib' : 'portal.usaha.nib', $usaha) }}" target="_blank" class="font-bold underline">Lihat</a> — unggah baru hanya jika ingin mengganti.</p>@endif
                <input type="file" name="file_nib" aria-label="Berkas NIB" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm">
                <p class="mt-1 text-xs text-slate-500">Berkas NIB dienkripsi (AES-256) dan hanya bisa dibuka Anda dan admin.</p></div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex gap-2">
                <button type="button" x-show="langkah > 1" @click="langkah--" class="rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold">Kembali</button>
                <button type="button" x-show="langkah < 4" @click="langkah++" class="rounded-full bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white">Lanjut</button>
            </div>
            <div class="flex gap-2">
                @if ($olehAdmin || $usaha->status_verifikasi === 'approved')
                    <button name="aksi" value="draft" class="rounded-full bg-purple-900 px-5 py-2.5 text-sm font-bold text-white">Simpan Perubahan</button>
                @else
                    <button name="aksi" value="draft" class="rounded-full border border-purple-200 bg-white px-5 py-2.5 text-sm font-bold text-purple-900">Simpan Draft</button>
                    <button name="aksi" value="ajukan" class="rounded-full bg-purple-900 px-5 py-2.5 text-sm font-bold text-white">Ajukan Verifikasi</button>
                @endif
            </div>
        </div>
    </div>

    {{-- Panel kelengkapan --}}
    <aside class="space-y-4 lg:sticky lg:top-6 lg:self-start">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="mb-2 flex justify-between text-sm"><span class="font-bold text-slate-900">Kelengkapan Profil</span><span class="font-bold text-purple-900" x-text="persen + '%'"></span></div>
            <div class="h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-purple-700 transition-all" :style="`width:${persen}%`"></div></div>
            <ul class="mt-3 space-y-1 text-xs text-slate-500"><template x-for="k in kurang" :key="k"><li class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-amber-400"></span><span x-text="k"></span></li></template></ul>
            <p x-show="!kurang.length" class="mt-3 text-xs font-semibold text-emerald-700">Semua data utama sudah terisi.</p>
        </div>
        <div class="rounded-2xl border border-purple-100 bg-purple-50 p-5 text-xs text-purple-900">
            <p class="font-bold">Alur verifikasi</p>
            <p class="mt-1">Draft → Menunggu Verifikasi → Terverifikasi (tampil di peta). Jika ditolak, perbaiki sesuai catatan kurator lalu ajukan ulang.</p>
        </div>
    </aside>
</form>
@endsection
