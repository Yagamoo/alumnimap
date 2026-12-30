<?php

namespace App\Support;

use App\Http\Requests\Portal\UsahaRequest;
use App\Models\Business;
use App\Models\BusinessCategory;
use Illuminate\Support\Facades\Storage;

/** Pengisian form usaha yang dipakai bersama oleh portal alumni dan admin. */
class FormUsaha
{
    private const KOLOM = [
        'nama_usaha', 'bentuk_usaha', 'category_id', 'tahun_berdiri', 'jumlah_karyawan', 'slogan', 'deskripsi',
        'provinsi', 'kota_kabupaten', 'kecamatan', 'kode_pos', 'alamat_lengkap', 'latitude', 'longitude',
        'radius_layanan_km', 'kontak_bisnis', 'email_bisnis', 'link_website_sosmed', 'nomor_nib',
    ];

    public static function data(Business $b): array
    {
        return [
            'usaha' => $b,
            'klaster' => BusinessCategory::orderBy('nama_kategori')->get(),
            'galeriLama' => collect($b->galeri ?? [])->map(fn ($p) => ['path' => $p, 'url' => Business::urlFile($p)])->filter(fn ($g) => $g['url'])->values(),
        ];
    }

    /** Isi atribut dari request dan simpan berkas. Status diatur pemanggil. */
    public static function isi(Business $b, UsahaRequest $r): void
    {
        $b->fill($r->safe()->only(self::KOLOM));
        $b->tags = $r->input('tags') ?: null;
        $b->instagram = $r->filled('instagram') ? ltrim($r->input('instagram'), '@') : null;
        $b->jadwal_operasional = $r->input('jadwal');
        $b->jam_operasional = Business::ringkasJadwal($r->input('jadwal'));

        foreach (['logo' => 'logo_bisnis', 'foto_sampul' => 'foto_sampul'] as $input => $kolom) {
            if ($r->hasFile($input)) {
                self::hapusPublik($b->{$kolom});
                $b->{$kolom} = $r->file($input)->store("usaha/{$input}", 'public');
            }
        }

        // Berkas lama dihapus saat diganti atau saat nomor NIB dikosongkan.
        if ($b->file_nib && ($r->hasFile('file_nib') || blank($b->nomor_nib))) {
            Storage::disk('local')->delete($b->file_nib);
            $b->file_nib = null;
        }
        if ($r->hasFile('file_nib')) {
            $b->file_nib = BerkasPrivat::simpan($r->file('file_nib'), 'nib');
        }

        $galeri = collect($b->galeri ?? []);
        foreach ((array) $r->input('hapus_galeri') as $p) {
            if ($galeri->contains($p)) { // hanya path milik usaha ini
                self::hapusPublik($p);
                $galeri = $galeri->reject(fn ($x) => $x === $p);
            }
        }
        foreach ((array) $r->file('galeri') as $f) {
            if ($galeri->count() < Business::MAKS_GALERI) {
                $galeri->push($f->store('usaha/galeri', 'public'));
            }
        }
        $b->galeri = $galeri->values()->all() ?: null;
    }

    private static function hapusPublik(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Nilai kolom sebagai teks, untuk membandingkan sebelum dan sesudah diisi.
     *
     * @return array<string, string>
     */
    public static function potret(Business $b): array
    {
        $nilai = $b->only([...self::KOLOM, 'tags', 'instagram', 'logo_bisnis', 'foto_sampul', 'galeri', 'file_nib']);
        // Bentuk JSON jadwal bisa berbeda padahal jamnya sama.
        $nilai['jadwal_operasional'] = Business::kelompokJadwal($b->jadwal_operasional ?? []);

        return array_map(fn ($v) => is_array($v) ? json_encode($v) : (string) $v, $nilai);
    }
}
