<?php

namespace App\Console\Commands;

use App\Enums\GrupTelegram;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Models\Pengaturan;
use App\Models\Tiket;
use App\Services\TelegramService;
use Illuminate\Console\Command;

class KirimPengingatTiketTelat extends Command
{
    protected $signature = 'teras:pengingat-tiket-telat';

    protected $description = 'Kirim pengingat Telegram untuk tiket berstatus baru yang melewati ambang telat (BR-14).';

    public function handle(TelegramService $telegramService): int
    {
        $ambangMenit = max(1, (int) (Pengaturan::query()->where('kunci', 'ambang_timer_merah')->value('nilai') ?? 10));
        $batas = now()->subMinutes($ambangMenit);

        $tiketTelat = Tiket::query()
            ->where('status', StatusTiket::Baru->value)
            ->whereHas('pesanan', fn ($q) => $q->where('status', '!=', StatusPesanan::Dibatalkan->value))
            ->whereDoesntHave('notifikasiTelegram', fn ($q) => $q->where('grup', GrupTelegram::Pengingat->value))
            ->with('pesanan.meja')
            ->get()
            ->filter(function (Tiket $tiket) use ($batas): bool {
                $waktuBaru = $tiket->waktu_baru ?? $tiket->created_at;

                return $waktuBaru !== null && $waktuBaru->lessThanOrEqualTo($batas);
            });

        foreach ($tiketTelat as $tiket) {
            $pesan = sprintf(
                '[PENGINGAT TELAT > %d mnt] Tiket #%d (%s) | Pesanan %s | Meja %s',
                $ambangMenit,
                $tiket->id,
                strtoupper($tiket->stasiun->value),
                $tiket->pesanan->nomor_pesanan,
                $tiket->pesanan->meja?->nomor ?? '-',
            );

            $telegramService->antrekan(GrupTelegram::Pengingat, $tiket, $pesan);
        }

        return self::SUCCESS;
    }
}
