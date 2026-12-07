<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            BusinessCategorySeeder::class,
            BusinessSeeder::class,
            ProductSeeder::class,
            B2bForumSeeder::class,
            PromoVoucherSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
