<?php

namespace Database\Seeders;

use App\Models\BusinessCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BusinessCategorySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $data = [
            ['Teknologi & IT', 'Software house, SaaS, game development, keamanan siber, AI solutions & IoT hardware.', 'markers/it.png'],
            ['Kuliner & Kafe', 'Coffee shop kekinian, resto franchise, katering korporasi, kuliner khas & roastery artisan.', 'markers/kuliner.png'],
            ['Industri Kreatif & Media', 'Studio animasi 2D/3D, rumah produksi video iklan, visual effects, game art & fotografi.', 'markers/kreatif.png'],
            ['Konsultan & Bisnis', 'Konsultan perpajakan, legalitas PT/CV, audit keamanan IT, riset pasar & agensi branding.', 'markers/konsultan.png'],
            ['Ritel & Percetakan', 'Distributor merchandise, offset percetakan cepat, packaging, apparel & hardware IT.', 'markers/ritel.png'],
            ['Pendidikan & Pelatihan', 'Coding bootcamp, bimbingan belajar saintek, sertifikasi BNSP & pelatihan vokasi digital.', 'markers/edu.png'],
        ];

        foreach ($data as [$nama, $deskripsi, $icon]) {
            BusinessCategory::updateOrCreate(
                ['slug' => Str::slug($nama)],
                ['nama_kategori' => $nama, 'deskripsi' => $deskripsi, 'icon_marker' => $icon]
            );
        }
    }
}
