<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SinkronAppsScript
{
    public function catat(string $aksi, Pesanan $pesanan): void
    {
        $url = config('services.apps_script.webhook_url');

        if (! is_string($url) || $url === '') {
            Log::info('Sinkronisasi Apps Script dilewati karena URL belum dikonfigurasi.', [
                'aksi' => $aksi,
                'pesanan_id' => $pesanan->id,
            ]);

            return;
        }

        Http::timeout(5)
            ->post($url, [
                'aksi' => $aksi,
                'pesanan' => $pesanan->toArray(),
            ])
            ->throw();
    }
}
