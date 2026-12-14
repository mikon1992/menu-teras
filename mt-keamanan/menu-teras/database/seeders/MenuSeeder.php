<?php

namespace Database\Seeders;

use App\Enums\Stasiun;
use App\Models\KategoriMenu;
use App\Models\MenuItem;
use App\Models\VarianMenu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $kopi = KategoriMenu::firstOrCreate(
            ['nama' => 'Kopi & Minuman'],
            ['urutan' => 1],
        );

        $makanan = KategoriMenu::firstOrCreate(
            ['nama' => 'Makanan Utama'],
            ['urutan' => 2],
        );

        $camilan = KategoriMenu::firstOrCreate(
            ['nama' => 'Camilan'],
            ['urutan' => 3],
        );

        $daftarMenu = [
            [
                'kategori_id' => $kopi->id,
                'nama' => 'Es Kopi Susu Teras',
                'harga' => 22000,
                'stasiun' => Stasiun::Barista,
                'varian' => [
                    ['nama' => 'Reguler', 'tambahan_harga' => 0],
                    ['nama' => 'Large', 'tambahan_harga' => 5000],
                    ['nama' => 'Oat Milk', 'tambahan_harga' => 8000],
                ],
            ],
            [
                'kategori_id' => $kopi->id,
                'nama' => 'Americano',
                'harga' => 18000,
                'stasiun' => Stasiun::Barista,
                'varian' => [
                    ['nama' => 'Hot', 'tambahan_harga' => 0],
                    ['nama' => 'Iced', 'tambahan_harga' => 2000],
                ],
            ],
            [
                'kategori_id' => $kopi->id,
                'nama' => 'Matcha Latte',
                'harga' => 25000,
                'stasiun' => Stasiun::Barista,
                'varian' => [
                    ['nama' => 'Hot', 'tambahan_harga' => 0],
                    ['nama' => 'Iced', 'tambahan_harga' => 2000],
                ],
            ],
            [
                'kategori_id' => $kopi->id,
                'nama' => 'Lychee Tea',
                'harga' => 20000,
                'stasiun' => Stasiun::Barista,
                'varian' => [
                    ['nama' => 'Iced', 'tambahan_harga' => 0],
                ],
            ],
            [
                'kategori_id' => $makanan->id,
                'nama' => 'Nasi Goreng Teras',
                'harga' => 32000,
                'stasiun' => Stasiun::Kitchen,
                'varian' => [
                    ['nama' => 'Original', 'tambahan_harga' => 0],
                    ['nama' => 'Pedas', 'tambahan_harga' => 0],
                    ['nama' => 'Extra Telur', 'tambahan_harga' => 5000],
                ],
            ],
            [
                'kategori_id' => $makanan->id,
                'nama' => 'Mie Goreng Jawa',
                'harga' => 28000,
                'stasiun' => Stasiun::Kitchen,
                'varian' => [
                    ['nama' => 'Original', 'tambahan_harga' => 0],
                    ['nama' => 'Pedas', 'tambahan_harga' => 0],
                ],
            ],
            [
                'kategori_id' => $makanan->id,
                'nama' => 'Chicken Katsu Bowl',
                'harga' => 35000,
                'stasiun' => Stasiun::Kitchen,
                'varian' => [
                    ['nama' => 'Teriyaki', 'tambahan_harga' => 0],
                    ['nama' => 'Sambal Matah', 'tambahan_harga' => 3000],
                ],
            ],
            [
                'kategori_id' => $makanan->id,
                'nama' => 'Ayam Geprek Sambal Bawang',
                'harga' => 30000,
                'stasiun' => Stasiun::Kitchen,
                'varian' => [
                    ['nama' => 'Level 1', 'tambahan_harga' => 0],
                    ['nama' => 'Level 3', 'tambahan_harga' => 0],
                ],
            ],
            [
                'kategori_id' => $camilan->id,
                'nama' => 'Kentang Goreng',
                'harga' => 18000,
                'stasiun' => Stasiun::Kitchen,
                'varian' => [
                    ['nama' => 'Original', 'tambahan_harga' => 0],
                    ['nama' => 'Keju', 'tambahan_harga' => 4000],
                ],
            ],
            [
                'kategori_id' => $camilan->id,
                'nama' => 'Pisang Bakar Cokelat Keju',
                'harga' => 22000,
                'stasiun' => Stasiun::Kitchen,
                'varian' => [
                    ['nama' => 'Original', 'tambahan_harga' => 0],
                    ['nama' => 'Tambah Es Krim', 'tambahan_harga' => 6000],
                ],
            ],
        ];

        foreach ($daftarMenu as $itemData) {
            $varianList = $itemData['varian'];
            unset($itemData['varian']);

            $menuItem = MenuItem::firstOrCreate(
                [
                    'kategori_id' => $itemData['kategori_id'],
                    'nama' => $itemData['nama'],
                ],
                [
                    'harga' => $itemData['harga'],
                    'stasiun' => $itemData['stasiun'],
                    'sold_out' => false,
                    'aktif' => true,
                ],
            );

            foreach ($varianList as $varianData) {
                VarianMenu::firstOrCreate(
                    [
                        'menu_item_id' => $menuItem->id,
                        'nama' => $varianData['nama'],
                    ],
                    [
                        'tambahan_harga' => $varianData['tambahan_harga'],
                    ],
                );
            }
        }
    }
}
