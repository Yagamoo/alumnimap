<?php

namespace Database\Seeders;

use App\Models\AlumniProfile;
use App\Models\Business;
use App\Models\BusinessAnalytic;
use App\Models\BusinessCategory;
use App\Models\BusinessReport;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BusinessSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $alumni = AlumniProfile::where('nim', '26.22.2589')->firstOrFail();
        $kuliner = BusinessCategory::where('nama_kategori', 'Kuliner & Kafe')->firstOrFail();
        $jasaIt = BusinessCategory::where('nama_kategori', 'Teknologi & IT')->firstOrFail();
        $pembeli = User::where('email', 'budi@gmail.com')->firstOrFail();

        $business1 = Business::updateOrCreate(
            ['nama_usaha' => 'Kopi Ringroad Amikom'],
            [
                'alumni_id' => $alumni->id,
                'category_id' => $kuliner->id,
                'bentuk_usaha' => 'Mikro',
                'deskripsi' => 'Kedai kopi dan coworking space milik alumni Amikom dengan biji kopi lokal pilihan.',
                'provinsi' => 'DI Yogyakarta',
                'kota_kabupaten' => 'Sleman',
                'kecamatan' => 'Depok',
                'tags' => ['Specialty Coffee', 'Coworking'],
                'alamat_lengkap' => 'Jl. Ring Road Utara, Condongcatur, Depok, Sleman, DI Yogyakarta',
                'latitude' => -7.75990490,
                'longitude' => 110.40834240,
                'jam_operasional' => '08:00 - 23:00 WIB',
                'kontak_bisnis' => '6281234567890',
                'link_website_sosmed' => 'https://instagram.com/kopiringroad.amikom',
                'logo_bisnis' => 'businesses/logos/kopi-ringroad.png',
                'foto_sampul' => 'businesses/covers/kopi-ringroad-cover.jpg',
                'status_verifikasi' => 'approved',
                'is_featured' => true,
            ]
        );

        Business::updateOrCreate(
            ['nama_usaha' => 'Cindaga Digital Studio'],
            [
                'alumni_id' => $alumni->id,
                'category_id' => $jasaIt->id,
                'bentuk_usaha' => 'CV',
                'deskripsi' => 'Layanan pembuatan website UMKM, branding visual, dan optimasi peta digital.',
                'provinsi' => 'DI Yogyakarta',
                'kota_kabupaten' => 'Sleman',
                'kecamatan' => 'Depok',
                'tags' => ['Website UMKM', 'Branding'],
                'alamat_lengkap' => 'Jl. Kaliurang KM 7, Depok, Sleman, DI Yogyakarta',
                'latitude' => -7.74712000,
                'longitude' => 110.39125000,
                'jam_operasional' => '09:00 - 17:00 WIB',
                'kontak_bisnis' => '6281234567890',
                'link_website_sosmed' => 'https://cindagadigital.id',
                'status_verifikasi' => 'pending',
                'is_featured' => false,
            ]
        );

        Review::updateOrCreate(
            ['business_id' => $business1->id, 'user_id' => $pembeli->id],
            [
                'nama_pengulas' => 'Budi Santoso',
                'rating' => 5,
                'komentar' => 'Kopinya enak, Wi-Fi kencang, cocok buat kerja kelompok.',
            ]
        );

        BusinessReport::updateOrCreate(
            ['business_id' => $business1->id, 'user_id' => $pembeli->id],
            [
                'alasan_laporan' => 'lainnya',
                'deskripsi_laporan' => 'Jam operasional di deskripsi perlu diperbarui.',
                'status_laporan' => 'resolved',
            ]
        );

        BusinessAnalytic::firstOrCreate([
            'business_id' => $business1->id,
            'jenis_interaksi' => 'view_profile',
        ]);

        BusinessAnalytic::firstOrCreate([
            'business_id' => $business1->id,
            'jenis_interaksi' => 'click_route',
        ]);
    }
}
