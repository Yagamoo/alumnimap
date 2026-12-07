<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BusinessCategorySeeder::class,
            UserSeeder::class,
            BusinessSeeder::class,
            ProductSeeder::class,
            B2bForumSeeder::class,
            PromoVoucherSeeder::class,
            OrderSeeder::class,
            LandingDemoSeeder::class,
        ]);
    }
}
