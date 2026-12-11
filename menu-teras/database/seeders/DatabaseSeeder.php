<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PengaturanSeeder::class,
            PenggunaSeeder::class,
            MejaSeeder::class,
            MenuSeeder::class,
        ]);
    }
}
