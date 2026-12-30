<?php

namespace Database\Seeders;

use App\Models\AlumniProfile;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Data demo untuk landing page: usaha approved, featured, review, tag & lokasi. */
class LandingDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $pemilik = [
            ['andi@alumni.amikom.ac.id', 'Andi Prasetyo, S.Kom', '17.11.1402', 'Informatika', 2016, 2020],
            ['rina@alumni.amikom.ac.id', 'Rina Anggraini, S.Kom', '18.12.1010', 'Sistem Informasi', 2018, 2022],
            ['kotagede@alumni.amikom.ac.id', 'Fajar Wicaksono, A.Md', '15.01.0771', 'Manajemen Informatika', 2015, 2018],
            ['budi.s@alumni.amikom.ac.id', 'Budi Santoso, S.Kom', '19.11.3150', 'Teknologi Informasi', 2019, 2023],
        ];

        $profil = [];
        foreach ($pemilik as [$email, $nama, $nim, $prodi, $masuk, $lulus]) {
            $user = User::updateOrCreate(['email' => $email], [
                'password' => 'Alumni@123', 'role' => 'alumni', 'status_akun' => 'active',
                'status_verifikasi' => 'approved', 'email_verified_at' => now(),
            ]);
            $profil[] = AlumniProfile::updateOrCreate(['user_id' => $user->id], [
                'nim' => $nim, 'nama_lengkap' => $nama,
                'jenjang' => $prodi === 'Manajemen Informatika' ? 'D3' : 'S1', 'prodi' => $prodi,
                'tahun_masuk' => $masuk, 'tahun_lulus' => $lulus,
                'file_ijazah' => 'private/ijazah/demo.pdf', 'no_wa' => '6281200000'.rand(100, 999),
                'status_verifikasi' => 'approved', 'verified_at' => now(),
            ]);
        }

        $kategori = BusinessCategory::pluck('id', 'slug');

        // [nama, bentuk usaha, owner idx, slug klaster, kota, kecamatan, provinsi, lat, lng, featured, tags, deskripsi]
        $usaha = [
            ['PixelCraft Digital Labs', 'PT', 0, 'teknologi-it', 'Sleman', 'Condongcatur', 'DI Yogyakarta', -7.7571, 110.4122, true, ['Mobile App', 'Custom SaaS'], 'Software house untuk aplikasi mobile dan SaaS pesanan khusus.'],
            ['Seduh Karsa Roastery', 'CV', 1, 'kuliner-kafe', 'Sleman', 'Seturan', 'DI Yogyakarta', -7.7740, 110.4125, true, ['Specialty Beans', 'B2B Supply'], 'Roastery biji kopi nusantara untuk kafe dan korporasi.'],
            ['Mataram Motion Studios', 'CV', 2, 'industri-kreatif-media', 'Yogyakarta', 'Kotagede', 'DI Yogyakarta', -7.8290, 110.3980, true, ['3D CGI & VFX', 'Game Assets'], 'Studio animasi 3D dan visual effects untuk iklan dan game.'],
            ['Graha Citra Kreasi', 'CV', 3, 'ritel-percetakan', 'Sleman', 'Gejayan', 'DI Yogyakarta', -7.7620, 110.3870, false, ['Digital Offset', 'Corporate Souvenir'], 'Percetakan digital dan souvenir korporat.'],
            ['Arunika Legal & Tax', 'Firma', 0, 'konsultan-bisnis', 'Sleman', 'Depok', 'DI Yogyakarta', -7.7650, 110.4000, false, ['Legalitas PT/CV', 'Pajak UMKM'], 'Konsultan legalitas dan perpajakan untuk usaha rintisan.'],
            ['Kelas Kode Nusantara', 'PT', 1, 'pendidikan-pelatihan', 'Semarang', 'Tembalang', 'Jawa Tengah', -7.0500, 110.4400, false, ['Bootcamp', 'Sertifikasi BNSP'], 'Bootcamp pemrograman dan pelatihan sertifikasi.'],
            ['Dapur Lawang Katering', 'Mikro', 2, 'kuliner-kafe', 'Bandung', 'Coblong', 'Jawa Barat', -6.8900, 107.6100, false, ['Katering Kantor'], 'Katering harian untuk kantor dan acara.'],
            ['Sinar Cetak Packaging', 'Mikro', 3, 'ritel-percetakan', 'Surabaya', 'Gubeng', 'Jawa Timur', -7.2750, 112.7500, false, ['Packaging', 'Custom Box'], 'Kemasan custom untuk UMKM makanan.'],
        ];

        $pengulas = ['Sari', 'Dimas', 'Wulan', 'Yoga', 'Nadia', 'Reza'];
        $ratings = [5, 5, 4, 5, 4, 5];

        foreach ($usaha as $i => [$nama, $bentuk, $o, $slug, $kota, $kec, $prov, $lat, $lng, $feat, $tags, $desk]) {
            $b = Business::updateOrCreate(['nama_usaha' => $nama], [
                'alumni_id' => $profil[$o]->id, 'category_id' => $kategori[$slug],
                'bentuk_usaha' => $bentuk, 'deskripsi' => $desk, 'provinsi' => $prov, 'kota_kabupaten' => $kota, 'kecamatan' => $kec,
                'alamat_lengkap' => "$kec, $kota, $prov", 'latitude' => $lat, 'longitude' => $lng,
                'jam_operasional' => '09:00 - 17:00 WIB', 'kontak_bisnis' => '6281234567890',
                'foto_sampul' => 'businesses/covers/'.Str::slug($nama).'.jpg',
                'tags' => $tags, 'status_verifikasi' => 'approved', 'is_featured' => $feat,
            ]);

            foreach (array_slice($pengulas, 0, 3 + $i % 4) as $k => $nm) {
                Review::updateOrCreate(['business_id' => $b->id, 'nama_pengulas' => $nm], [
                    'rating' => $ratings[$k], 'komentar' => 'Pelayanan profesional dan hasilnya memuaskan.',
                ]);
            }
        }
    }
}
