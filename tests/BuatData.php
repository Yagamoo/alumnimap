<?php

namespace Tests;

use App\Models\AlumniProfile;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\User;

/** Pembuat data contoh untuk feature test. */
trait BuatData
{
    private int $urut = 0;

    protected function buatAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status_verifikasi' => 'approved']);
    }

    protected function buatMasyarakat(string $nama = 'Budi Santoso'): User
    {
        $user = User::factory()->create(['status_verifikasi' => 'approved']);
        $user->masyarakat()->create(['nama' => $nama, 'no_telp' => '6285612345678', 'gender' => 'L']);

        return $user;
    }

    protected function buatAlumni(string $verifikasi = 'approved', string $akun = 'active'): AlumniProfile
    {
        $user = User::factory()->create(['role' => 'alumni', 'status_akun' => $akun, 'status_verifikasi' => $verifikasi]);

        return $user->alumniProfile()->create([
            'nim' => sprintf('26.22.%04d', ++$this->urut),
            'nama_lengkap' => 'Andi Prasetyo, S.Kom.',
            'jenjang' => 'S1', 'prodi' => 'Informatika', 'tahun_masuk' => 2016, 'tahun_lulus' => 2020,
            'file_ijazah' => 'ijazah/contoh.pdf', 'no_wa' => '6281234567890', 'status_verifikasi' => $verifikasi,
        ]);
    }

    protected function buatKategori(): BusinessCategory
    {
        return BusinessCategory::firstOrCreate(['slug' => 'kuliner-kafe'], ['nama_kategori' => 'Kuliner & Kafe']);
    }

    protected function buatUsaha(AlumniProfile $pemilik, string $status = 'approved', array $atribut = []): Business
    {
        return Business::create([
            'alumni_id' => $pemilik->id,
            'category_id' => $this->buatKategori()->id,
            ...collect($this->isianUsaha())->except(['aksi', 'category_id'])->all(),
            'status_verifikasi' => $status,
            ...$atribut,
        ]);
    }

    /** Isian form usaha yang lengkap dan sah (tanpa NIB, karena NIB opsional). */
    protected function isianUsaha(array $ubah = []): array
    {
        return [
            'aksi' => 'ajukan',
            'nama_usaha' => 'Kopi Uji Coba',
            'bentuk_usaha' => 'CV',
            'category_id' => $this->buatKategori()->id,
            'deskripsi' => 'Kedai kopi milik alumni dengan biji kopi lokal pilihan terbaik.',
            'provinsi' => 'DI Yogyakarta',
            'kota_kabupaten' => 'Sleman',
            'alamat_lengkap' => 'Jl. Ring Road Utara, Condongcatur, Sleman',
            'latitude' => -7.7599,
            'longitude' => 110.4083,
            'radius_layanan_km' => 25,
            'kontak_bisnis' => '6281234567890',
            ...$ubah,
        ];
    }
}
