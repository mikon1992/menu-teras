<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Seeder akun contoh hanya berjalan di environment local atau testing.');

            return;
        }

        $akun = [
            [
                'nama' => 'Owner Utama',
                'username' => 'owner',
                'role' => Role::Owner,
                'pin' => '123456',
                'is_owner_utama' => true,
                'akses_villa' => true,
                'aktif' => true,
            ],
            [
                'nama' => 'Kasir Teras',
                'username' => 'kasir',
                'role' => Role::Kasir,
                'pin' => '234567',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'HP Kasir',
                'username' => 'bukti',
                'role' => Role::Bukti,
                'pin' => '345678',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Barista Teras',
                'username' => 'barista',
                'role' => Role::Barista,
                'pin' => '456789',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Kitchen Teras',
                'username' => 'kitchen',
                'role' => Role::Kitchen,
                'pin' => '567890',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Pramusaji Teras',
                'username' => 'pramusaji',
                'role' => Role::Pramusaji,
                'pin' => '678901',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Pegawai Teras',
                'username' => 'pegawai',
                'role' => Role::Pegawai,
                'pin' => '789012',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'OB Teras',
                'username' => 'ob',
                'role' => Role::Ob,
                'pin' => '890123',
                'is_owner_utama' => false,
                'akses_villa' => false,
                'aktif' => true,
            ],
            [
                'nama' => 'Staf Villa',
                'username' => 'villa',
                'role' => Role::Villa,
                'pin' => '901234',
                'is_owner_utama' => false,
                'akses_villa' => true,
                'aktif' => true,
            ],
        ];

        foreach ($akun as $data) {
            $pengguna = Pengguna::firstOrCreate(
                ['username' => $data['username']],
                [
                    'nama' => $data['nama'],
                    'role' => $data['role'],
                    'pin' => $data['pin'],
                    'is_owner_utama' => $data['is_owner_utama'],
                    'akses_villa' => $data['akses_villa'],
                    'aktif' => $data['aktif'],
                ],
            );

            if ($pengguna->wasRecentlyCreated) {
                continue;
            }

            // Jangan pernah menimpa PIN akun yang sudah ada; hanya perbarui data lain.
            $pengguna->update([
                'nama' => $data['nama'],
                'role' => $data['role'],
                'is_owner_utama' => $data['is_owner_utama'],
                'akses_villa' => $data['akses_villa'],
                'aktif' => $data['aktif'],
            ]);
        }
    }
}
