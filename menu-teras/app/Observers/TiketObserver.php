<?php

namespace App\Observers;

use App\Enums\GrupTelegram;
use App\Enums\Stasiun;
use App\Enums\StatusTiket;
use App\Models\Tiket;
use App\Services\LogService;
use App\Services\TelegramService;

class TiketObserver
{
    public function created(Tiket $tiket): void
    {
        $tiket->loadMissing('pesanan.meja');

        $grup = $tiket->stasiun === Stasiun::Barista
            ? GrupTelegram::Barista
            : GrupTelegram::Kitchen;

        $pesan = sprintf(
            '[TIKET BARU - %s] Pesanan %s | Meja %s (%s)',
            strtoupper($tiket->stasiun->value),
            $tiket->pesanan->nomor_pesanan,
            $tiket->pesanan->meja?->nomor ?? '-',
            $tiket->pesanan->nama_pemesan,
        );

        app(TelegramService::class)->antrekan($grup, $tiket, $pesan);
    }

    public function updated(Tiket $tiket): void
    {
        if (! $tiket->wasChanged('status')) {
            return;
        }

        $statusLama = $tiket->getOriginal('status');
        $dari = $statusLama instanceof StatusTiket ? $statusLama->value : (string) $statusLama;

        $tiket->loadMissing('pesanan.meja');

        LogService::catat(
            aksi: 'ubah_status_tiket',
            entitas: 'tiket',
            entitasId: $tiket->id,
            detail: [
                'pesanan_id' => $tiket->pesanan_id,
                'nomor_pesanan' => $tiket->pesanan->nomor_pesanan,
                'stasiun' => $tiket->stasiun->value,
                'dari' => $dari,
                'ke' => $tiket->status->value,
            ],
        );

        if ($tiket->status === StatusTiket::Siap) {
            $pesan = sprintf(
                '[SIAP ANTAR] Pesanan %s | Meja %s (%s) | Stasiun %s',
                $tiket->pesanan->nomor_pesanan,
                $tiket->pesanan->meja?->nomor ?? '-',
                $tiket->pesanan->nama_pemesan,
                strtoupper($tiket->stasiun->value),
            );

            app(TelegramService::class)->antrekan(GrupTelegram::Pramusaji, $tiket, $pesan);
        }
    }
}
