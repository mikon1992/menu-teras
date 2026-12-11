<?php

namespace Database\Seeders;

use App\Models\Meja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MejaSeeder extends Seeder
{
    public function run(): void
    {
        for ($nomor = 1; $nomor <= 10; $nomor++) {
            Meja::firstOrCreate(
                ['nomor' => (string) $nomor],
                ['kode_qr' => Str::random(16)],
            );
        }
    }
}
