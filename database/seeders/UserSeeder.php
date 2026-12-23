<?php

namespace Database\Seeders;

use App\Models\AlumniProfile;
use App\Models\Masyarakat;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // 1. Admin
        User::updateOrCreate(
            ['email' => 'admin@alumnimap.test'],
            [
                'password' => 'Admin@123',
                'role' => 'admin',
                'status_akun' => 'active',
                'status_verifikasi' => 'approved',
                'email_verified_at' => now(),
            ]
        );

        // 2. Alumni Terverifikasi
        $alumni1 = User::updateOrCreate(
            ['email' => 'jihan@alumni.amikom.ac.id'],
            [
                'password' => 'Alumni@123',
                'role' => 'alumni',
                'status_akun' => 'active',
                'status_verifikasi' => 'approved',
                'email_verified_at' => now(),
            ]
        );

        AlumniProfile::updateOrCreate(
            ['user_id' => $alumni1->id],
            [
                'nim' => '26.22.2589',
                'nama_lengkap' => 'Jihan Cindaga Dliyaul Haq',
                'jenjang' => 'S1',
                'prodi' => 'Sistem Informasi',
                'tahun_masuk' => 2021,
                'tahun_lulus' => 2025,
                'file_ijazah' => 'private/ijazah/jihan-ijazah.pdf',
                'no_wa' => '6281234567890',
                'status_verifikasi' => 'approved',
            ]
        );

        // 3. Alumni Menunggu Verifikasi
        $alumni2 = User::updateOrCreate(
            ['email' => 'iqbal@alumni.amikom.ac.id'],
            [
                'password' => 'Alumni@123',
                'role' => 'alumni',
                'status_akun' => 'pending',
                'status_verifikasi' => 'pending',
                'email_verified_at' => now(),
            ]
        );

        AlumniProfile::updateOrCreate(
            ['user_id' => $alumni2->id],
            [
                'nim' => '26.22.2590',
                'nama_lengkap' => 'Muh Iqbal Nur Pamungkas',
                'jenjang' => 'S1',
                'prodi' => 'Sistem Informasi',
                'tahun_masuk' => 2022,
                'tahun_lulus' => 2026,
                'file_ijazah' => 'private/ijazah/iqbal-ijazah.pdf',
                'no_wa' => '6281298765432',
                'status_verifikasi' => 'pending',
            ]
        );

        // 4. Masyarakat Umum
        $masyarakatUser = User::updateOrCreate(
            ['email' => 'budi@gmail.com'],
            [
                'password' => 'User@123',
                'role' => 'masyarakat',
                'status_akun' => 'active',
                'status_verifikasi' => 'approved',
                'email_verified_at' => now(),
            ]
        );

        Masyarakat::updateOrCreate(
            ['user_id' => $masyarakatUser->id],
            [
                'nama' => 'Budi Santoso',
                'no_telp' => '6285612345678',
                'gender' => 'L',
            ]
        );
    }
}
