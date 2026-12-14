<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Models\Pengguna;
use App\Models\Tiket;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    /**
     * Transisi berurutan stasiun: baru -> diterima -> diproses -> siap (BR-05).
     */
    public function ubahStatus(Tiket $tiket, StatusTiket $statusBaru, ?Pengguna $aktor = null): Tiket
    {
        return DB::transaction(function () use ($tiket, $statusBaru): Tiket {
            /** @var Tiket $terkunci */
            $terkunci = Tiket::query()
                ->with('pesanan')
                ->whereKey($tiket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->pesanan->status === StatusPesanan::Dibatalkan) {
                throw ValidationException::withMessages([
                    'tiket' => 'Tiket dari pesanan yang dibatalkan tidak dapat diubah.',
                ]);
            }

            $transisiBerikutnya = $this->statusBerikutnyaStasiun($terkunci->status);

            if ($transisiBerikutnya === null || $statusBaru !== $transisiBerikutnya) {
                throw ValidationException::withMessages([
                    'status' => "Transisi status tiket dari {$terkunci->status->value} ke {$statusBaru->value} tidak diizinkan.",
                ]);
            }

            $kolomWaktu = match ($statusBaru) {
                StatusTiket::Diterima => 'waktu_diterima',
                StatusTiket::Diproses => 'waktu_diproses',
                StatusTiket::Siap => 'waktu_siap',
                default => null,
            };

            $payload = ['status' => $statusBaru];
            if ($kolomWaktu !== null) {
                $payload[$kolomWaktu] = now();
            }

            $terkunci->update($payload);

            $pesananSegar = $terkunci->pesanan->fresh(['meja', 'itemPesanan', 'tiket']) ?? $terkunci->pesanan;
            DB::afterCommit(fn () => app(SinkronAppsScript::class)->catat('status_pesanan_berubah', $pesananSegar));

            return $terkunci->fresh(['pesanan.meja', 'itemPesanan']) ?? $terkunci;
        });
    }

    /**
     * Tandai tiket siap menjadi diantar oleh Pramusaji (BR-06).
     */
    public function tandaiDiantar(Tiket $tiket, ?Pengguna $aktor = null): Tiket
    {
        return DB::transaction(function () use ($tiket, $aktor): Tiket {
            /** @var Tiket $terkunci */
            $terkunci = Tiket::query()
                ->with('pesanan')
                ->whereKey($tiket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->pesanan->status === StatusPesanan::Dibatalkan) {
                throw ValidationException::withMessages([
                    'tiket' => 'Tiket dari pesanan yang dibatalkan tidak dapat diantar.',
                ]);
            }

            if ($terkunci->status !== StatusTiket::Siap) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya tiket berstatus siap yang dapat ditandai diantar.',
                ]);
            }

            $terkunci->update([
                'status' => StatusTiket::Diantar,
                'waktu_diantar' => now(),
            ]);

            $pesananSegar = $this->orderService->cekSelesai($terkunci->pesanan, $aktor, catatSinkron: false);
            DB::afterCommit(fn () => app(SinkronAppsScript::class)->catat('status_pesanan_berubah', $pesananSegar));

            return $terkunci->fresh(['pesanan.meja', 'itemPesanan']) ?? $terkunci;
        });
    }

    public function statusBerikutnyaStasiun(StatusTiket $statusSekarang): ?StatusTiket
    {
        return match ($statusSekarang) {
            StatusTiket::Baru => StatusTiket::Diterima,
            StatusTiket::Diterima => StatusTiket::Diproses,
            StatusTiket::Diproses => StatusTiket::Siap,
            default => null,
        };
    }
}
