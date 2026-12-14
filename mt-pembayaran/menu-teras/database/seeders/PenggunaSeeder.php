<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            [
                'nama' => 'Owner Utama',
                'username' => 'owner',
                'role' => Role::Owner,
                'pin' => '1234',
                'is_owner_utama' => true,
                'akses_villa' => true,
                'aktif' => true,
            ],
            [
                'nama' => 'Kasir Teras',
                'username' => 'kasir',
                'role' => Role::Kasir,
                'pin' => '2345',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'HP Kasir',
                'username' => 'bukti',
                'role' => Role::Bukti,
                'pin' => '3456',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Barista Teras',
                'username' => 'barista',
                'role' => Role::Barista,
                'pin' => '4567',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Kitchen Teras',
                'username' => 'kitchen',
                'role' => Role::Kitchen,
                'pin' => '5678',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Pramusaji Teras',
                'username' => 'pramusaji',
                'role' => Role::Pramusaji,
                'pin' => '6789',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Pegawai Teras',
                'username' => 'pegawai',
                'role' => Role::Pegawai,
                'pin' => '7890',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'OB Teras',
                'username' => 'ob',
                'role' => Role::Ob,
                'pin' => '8901',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Staf Villa',
                'username' => 'villa',
                'role' => Role::Villa,
                'pin' => '9012',
                'is_owner_utama' => false,
                'akses_villa' => true,
                'aktif' => true,
            ],
        ];

        foreach ($akun as $data) {
            Pengguna::updateOrCreate(
                ['username' => $data['username']],
                $data,
            );
        }
    }
}
