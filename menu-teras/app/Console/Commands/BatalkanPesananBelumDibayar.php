<?php

namespace App\Console\Commands;

use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Services\LogService;
use App\Services\SinkronAppsScript;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BatalkanPesananBelumDibayar extends Command
{
    protected $signature = 'pesanan:batalkan-kedaluwarsa';

    protected $description = 'Batalkan pesanan yang melewati batas waktu pembayaran.';

    public function handle(SinkronAppsScript $sinkronAppsScript): int
    {
        $batasMenit = max(1, (int) Pengaturan::nilai('batas_menunggu_bayar_menit', '15'));
        $batasWaktu = now()->subMinutes($batasMenit);

        Pesanan::query()
            ->where('status', StatusPesanan::MenungguBayar->value)
            ->where('status_bayar', StatusBayar::BelumBayar->value)
            ->where('created_at', '<=', $batasWaktu)
            ->orderBy('id')
            ->chunkById(100, function ($pesananList) use ($sinkronAppsScript): void {
                foreach ($pesananList as $pesanan) {
                    DB::transaction(function () use ($pesanan, $sinkronAppsScript): void {
                        $terkunci = Pesanan::query()
                            ->whereKey($pesanan->id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            $terkunci === null
                            || $terkunci->status !== StatusPesanan::MenungguBayar
                            || $terkunci->status_bayar !== StatusBayar::BelumBayar
                        ) {
                            return;
                        }

                        $batasMenit = max(1, (int) Pengaturan::nilai('batas_menunggu_bayar_menit', '15'));
                        if ($terkunci->created_at?->greaterThan(now()->subMinutes($batasMenit))) {
                            return;
                        }

                        $terkunci->update([
                            'status' => StatusPesanan::Dibatalkan,
                            'alasan_batal' => 'Kedaluwarsa: belum dibayar',
                        ]);

                        LogService::catat(
                            aksi: 'pesanan_kedaluwarsa',
                            entitas: 'pesanan',
                            entitasId: $terkunci->id,
                            detail: [
                                'nomor_pesanan' => $terkunci->nomor_pesanan,
                                'alasan' => $terkunci->alasan_batal,
                            ],
                        );

                        $pesananSegar = $terkunci->fresh() ?? $terkunci;
                        DB::afterCommit(fn () => $sinkronAppsScript->catat('pesanan_dibatalkan', $pesananSegar));
                    });
                }
            });

        return self::SUCCESS;
    }
}
