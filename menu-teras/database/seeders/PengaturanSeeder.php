<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use Illuminate\Database\Seeder;

class PengaturanSeeder extends Seeder
{
    public function run(): void
    {
        $awal = [
            'wajib_bayar_dulu' => '1',
            'batas_menunggu_bayar_menit' => '15',
            'jam_buka' => '08:00',
            'ambang_timer_kuning' => '5',
            'ambang_timer_merah' => '10',
            'ambang_pesanan_nyangkut' => '15',
            'token_telegram' => '',
            'telegram_chat_id_barista' => '',
            'telegram_chat_id_kitchen' => '',
            'telegram_chat_id_pramusaji' => '',
            'telegram_chat_id_pengingat' => '',
            'nomor_pesanan_terakhir' => '100',
        ];

        foreach ($awal as $kunci => $nilai) {
            Pengaturan::updateOrCreate(
                ['kunci' => $kunci],
                ['nilai' => $nilai],
            );
        }
    }
}
