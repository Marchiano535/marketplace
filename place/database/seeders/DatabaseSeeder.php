<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlatformSettingSeeder::class,
            AdminSeeder::class,
            CategorySeeder::class,
            DemoMarketplaceSeeder::class,
        ]);
    }
}
