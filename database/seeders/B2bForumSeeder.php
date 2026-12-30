<?php

namespace Database\Seeders;

use App\Models\AlumniProfile;
use App\Models\B2bForum;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class B2bForumSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $alumni = AlumniProfile::where('nim', '26.22.2589')->firstOrFail();

        B2bForum::updateOrCreate(
            ['judul_post' => 'Cari Supplier Kemasan Cup dan Botol Kopi Wilayah Yogyakarta'],
            [
                'alumni_id' => $alumni->id,
                'kategori_post' => 'supplier',
                'isi_post' => 'Halo rekan alumni Amikom, kami sedang mencari supplier tetap untuk kemasan botol 1L dan cup sablon dengan minimal order fleksibel untuk kedai kopi kami di Sleman.',
            ]
        );

        B2bForum::updateOrCreate(
            ['judul_post' => 'Open Kemitraan Kolaborasi Event & Workshop UMKM Alumni'],
            [
                'alumni_id' => $alumni->id,
                'kategori_post' => 'kemitraan',
                'isi_post' => 'Kami membuka ruang kolaborasi tempat dan konsumsi bagi alumni yang ingin mengadakan workshop digital marketing atau temu bisnis di kawasan Condongcatur.',
            ]
        );
    }
}
