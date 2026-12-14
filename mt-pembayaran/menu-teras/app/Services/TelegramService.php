<?php

namespace App\Services;

use App\Enums\GrupTelegram;
use App\Enums\StatusKirimTelegram;
use App\Jobs\KirimNotifikasiTelegramJob;
use App\Models\NotifikasiTelegram;
use App\Models\Pengaturan;
use App\Models\Tiket;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class TelegramService
{
    public function antrekan(GrupTelegram $grup, ?Tiket $tiket, string $pesan): NotifikasiTelegram
    {
        $notifikasi = NotifikasiTelegram::create([
            'grup' => $grup,
            'tiket_id' => $tiket?->id,
            'pesan' => $pesan,
            'status_kirim' => StatusKirimTelegram::Pending,
            'percobaan' => 0,
        ]);

        KirimNotifikasiTelegramJob::dispatch($notifikasi->id)->afterCommit();

        return $notifikasi;
    }

    public function kirimLangsung(NotifikasiTelegram $notifikasi): bool
    {
        $percobaan = $notifikasi->percobaan + 1;

        $token = trim((string) (Pengaturan::query()->where('kunci', 'token_telegram')->value('nilai') ?? ''));
        $chatId = trim((string) (Pengaturan::query()->where('kunci', "telegram_chat_id_{$notifikasi->grup->value}")->value('nilai') ?? ''));

        if ($token === '' || $chatId === '') {
            $notifikasi->update([
                'status_kirim' => StatusKirimTelegram::Gagal,
                'percobaan' => $percobaan,
            ]);

            return false;
        }

        try {
            $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $notifikasi->pesan,
            ]);

            if (! $response->successful()) {
                $notifikasi->update([
                    'status_kirim' => StatusKirimTelegram::Gagal,
                    'percobaan' => $percobaan,
                ]);

                throw new RuntimeException("Telegram API mengembalikan status {$response->status()}.");
            }

            $notifikasi->update([
                'status_kirim' => StatusKirimTelegram::Terkirim,
                'percobaan' => $percobaan,
            ]);

            return true;
        } catch (Throwable $e) {
            $notifikasi->update([
                'status_kirim' => StatusKirimTelegram::Gagal,
                'percobaan' => $percobaan,
            ]);

            throw $e;
        }
    }
}
