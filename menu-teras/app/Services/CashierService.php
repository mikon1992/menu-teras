<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashierService
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    /**
     * Terima pembayaran pesanan menunggu_bayar dalam satu transaksi terkunci.
     */
    public function terimaPembayaran(
        Pesanan $pesanan,
        MetodeBayar $metode,
        ?int $uangDiterima,
        int $versiYangDilihat,
        ?Pengguna $aktor = null,
    ): Pesanan {
        return DB::transaction(function () use ($pesanan, $metode, $uangDiterima, $versiYangDilihat, $aktor): Pesanan {
            /** @var Pesanan $terkunci */
            $terkunci = Pesanan::query()
                ->with(['dibayarOleh'])
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status !== StatusPesanan::MenungguBayar) {
                if ($terkunci->status === StatusPesanan::Dibatalkan) {
                    throw ValidationException::withMessages([
                        'pesanan' => 'Pesanan sudah dibatalkan dan tidak dapat dibayar.',
                    ]);
                }

                if ($terkunci->status_bayar === StatusBayar::Lunas) {
                    $namaPembayar = $terkunci->dibayarOleh?->nama ?? 'Kasir';

                    throw ValidationException::withMessages([
                        'pesanan' => "Pesanan sudah dibayar oleh {$namaPembayar}.",
                    ]);
                }

                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan tidak berada pada status menunggu bayar.',
                ]);
            }

            if ($terkunci->versi !== $versiYangDilihat) {
                throw ValidationException::withMessages([
                    'versi' => 'Pesanan berubah, silakan muat ulang halaman.',
                ]);
            }

            $uangDiterimaFinal = null;
            $kembalianFinal = null;

            if ($metode === MetodeBayar::Tunai) {
                if ($uangDiterima === null || $uangDiterima < $terkunci->total) {
                    throw ValidationException::withMessages([
                        'uang_diterima' => 'Uang tunai yang diterima kurang dari total pembayaran.',
                    ]);
                }

                $uangDiterimaFinal = $uangDiterima;
                $kembalianFinal = $uangDiterima - $terkunci->total;
            }

            $terkunci->update([
                'status' => StatusPesanan::Dikonfirmasi,
                'status_bayar' => StatusBayar::Lunas,
                'metode_bayar' => $metode,
                'uang_diterima' => $uangDiterimaFinal,
                'kembalian' => $kembalianFinal,
                'dibayar_pada' => now(),
                'dibayar_oleh' => $aktor?->id,
            ]);

            $this->orderService->buatTiketPerStasiun($terkunci);
            $this->orderService->jalankanHookKonfirmasi($terkunci);

            LogService::catat(
                aksi: 'terima_pembayaran',
                entitas: 'pesanan',
                entitasId: $terkunci->id,
                detail: [
                    'nomor_pesanan' => $terkunci->nomor_pesanan,
                    'metode_bayar' => $metode->value,
                    'total' => $terkunci->total,
                    'uang_diterima' => $uangDiterimaFinal,
                    'kembalian' => $kembalianFinal,
                    'versi' => $terkunci->versi,
                ],
                pengguna: $aktor,
            );

            $pesananSegar = $terkunci->fresh(['meja', 'itemPesanan', 'tiket', 'dibayarOleh']) ?? $terkunci;
            DB::afterCommit(fn () => app(SinkronAppsScript::class)->catat('pesanan_dibayar', $pesananSegar));

            return $pesananSegar;
        });
    }

    /**
     * Tandai lunas pesanan wajib_bayar_dulu=0 yang sudah masuk dapur (tolak pembayaran ulang).
     */
    public function tandaiLunas(
        Pesanan $pesanan,
        MetodeBayar $metode,
        int $versiYangDilihat,
        ?int $uangDiterima = null,
        ?Pengguna $aktor = null,
    ): Pesanan {
        return DB::transaction(function () use ($pesanan, $metode, $versiYangDilihat, $uangDiterima, $aktor): Pesanan {
            /** @var Pesanan $terkunci */
            $terkunci = Pesanan::query()
                ->with(['dibayarOleh'])
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status === StatusPesanan::Dibatalkan) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan yang dibatalkan tidak dapat ditandai lunas.',
                ]);
            }

            if ($terkunci->status_bayar === StatusBayar::Lunas) {
                $namaPembayar = $terkunci->dibayarOleh?->nama ?? 'Kasir';

                throw ValidationException::withMessages([
                    'pesanan' => "Pesanan sudah dibayar oleh {$namaPembayar}.",
                ]);
            }

            if ($terkunci->status === StatusPesanan::MenungguBayar) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan menunggu bayar harus diproses melalui halaman pembayaran.',
                ]);
            }

            if ($terkunci->versi !== $versiYangDilihat) {
                throw ValidationException::withMessages([
                    'versi' => 'Pesanan berubah, silakan muat ulang halaman.',
                ]);
            }

            $uangDiterimaFinal = null;
            $kembalianFinal = null;

            if ($metode === MetodeBayar::Tunai) {
                $uangDiterimaFinal = $uangDiterima ?? $terkunci->total;
                if ($uangDiterimaFinal < $terkunci->total) {
                    throw ValidationException::withMessages([
                        'uang_diterima' => 'Uang tunai yang diterima kurang dari total pembayaran.',
                    ]);
                }
                $kembalianFinal = $uangDiterimaFinal - $terkunci->total;
            }

            $terkunci->update([
                'status_bayar' => StatusBayar::Lunas,
                'metode_bayar' => $metode,
                'uang_diterima' => $uangDiterimaFinal,
                'kembalian' => $kembalianFinal,
                'dibayar_pada' => now(),
                'dibayar_oleh' => $aktor?->id,
            ]);

            LogService::catat(
                aksi: 'tandai_lunas',
                entitas: 'pesanan',
                entitasId: $terkunci->id,
                detail: [
                    'nomor_pesanan' => $terkunci->nomor_pesanan,
                    'metode_bayar' => $metode->value,
                    'total' => $terkunci->total,
                    'uang_diterima' => $uangDiterimaFinal,
                    'kembalian' => $kembalianFinal,
                ],
                pengguna: $aktor,
            );

            $pesananSegar = $terkunci->fresh(['meja', 'itemPesanan', 'tiket', 'dibayarOleh']) ?? $terkunci;
            DB::afterCommit(fn () => app(SinkronAppsScript::class)->catat('pesanan_dibayar', $pesananSegar));

            return $pesananSegar;
        });
    }
}
