<?php

namespace App\Jobs;

use App\Enums\StatusKirimTelegram;
use App\Models\NotifikasiTelegram;
use App\Services\LogService;
use App\Services\TelegramService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class KirimNotifikasiTelegramJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $notifikasiId,
    ) {}

    public function handle(TelegramService $telegramService): void
    {
        $notifikasi = NotifikasiTelegram::query()->find($this->notifikasiId);

        if ($notifikasi === null || $notifikasi->status_kirim === StatusKirimTelegram::Terkirim) {
            return;
        }

        try {
            $telegramService->kirimLangsung($notifikasi);
        } catch (Throwable $e) {
            if ($this->job !== null && $this->attempts() < $this->tries) {
                $delay = $this->backoff[$this->attempts() - 1] ?? 60;
                $this->release($delay);

                return;
            }

            LogService::catat('telegram_gagal', 'notifikasi_telegram', $notifikasi->id, [
                'grup' => $notifikasi->grup->value,
                'tiket_id' => $notifikasi->tiket_id,
                'percobaan' => ($notifikasi->fresh() ?? $notifikasi)->percobaan,
                'pesan_error' => $e->getMessage(),
            ]);
        }
    }
}
