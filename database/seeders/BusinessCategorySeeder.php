<?php

namespace Database\Seeders;

use App\Models\BusinessCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BusinessCategorySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $categories = [
            ['nama_kategori' => 'Kuliner & Kopi', 'icon_marker' => 'markers/kuliner.png'],
            ['nama_kategori' => 'Jasa IT & Kreatif', 'icon_marker' => 'markers/it.png'],
            ['nama_kategori' => 'Fashion & Retail', 'icon_marker' => 'markers/fashion.png'],
            ['nama_kategori' => 'Pendidikan & Kursus', 'icon_marker' => 'markers/edu.png'],
        ];

        foreach ($categories as $category) {
            BusinessCategory::updateOrCreate(
                ['nama_kategori' => $category['nama_kategori']],
                ['icon_marker' => $category['icon_marker']]
            );
        }
    }
}