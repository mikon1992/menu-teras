<?php

namespace App\Observers;

use App\Enums\StatusTiket;
use App\Models\Tiket;
use App\Services\LogService;

class TiketObserver
{
    public function updated(Tiket $tiket): void
    {
        if (! $tiket->wasChanged('status')) {
            return;
        }

        $statusLama = $tiket->getOriginal('status');
        $dari = $statusLama instanceof StatusTiket ? $statusLama->value : (string) $statusLama;

        $tiket->loadMissing('pesanan');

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
    }
}
