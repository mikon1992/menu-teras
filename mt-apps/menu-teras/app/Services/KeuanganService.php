<?php

namespace App\Services;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\SumberDana;
use App\Models\Pengguna;
use App\Models\SesiKas;
use App\Models\TransaksiKeuangan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KeuanganService
{
    public function __construct(
        private readonly CashService $cashService,
    ) {}

    /**
     * Catat transaksi keuangan (pengeluaran, HPP, modal, atau prive) (BR-12, AC-28).
     */
    public function catat(
        JenisTransaksiKeuangan $jenis,
        SumberDana $sumberDana,
        int $jumlah,
        string $keterangan,
        Pengguna $aktor,
        bool $isUji = false,
    ): TransaksiKeuangan {
        $keterangan = trim($keterangan);

        if ($jumlah < 1) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah transaksi minimal Rp 1.',
            ]);
        }

        if ($keterangan === '') {
            throw ValidationException::withMessages([
                'keterangan' => 'Keterangan transaksi wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($jenis, $sumberDana, $jumlah, $keterangan, $aktor, $isUji): TransaksiKeuangan {
            $sesiKasId = null;

            if ($sumberDana === SumberDana::LaciKasir) {
                $sesiTerbuka = SesiKas::query()
                    ->whereNull('waktu_tutup')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($sesiTerbuka === null) {
                    throw ValidationException::withMessages([
                        'sumber_dana' => 'Tidak ada sesi kas terbuka. Buka kas terlebih dahulu untuk transaksi laci kasir.',
                    ]);
                }

                $sesiKasId = $sesiTerbuka->id;

                if (in_array($jenis, [
                    JenisTransaksiKeuangan::Pengeluaran,
                    JenisTransaksiKeuangan::Hpp,
                    JenisTransaksiKeuangan::Prive,
                ], true)) {
                    $saldoLaci = $this->cashService->saldoSeharusnya($sesiTerbuka);

                    if ($jumlah > $saldoLaci) {
                        $saldoFormatted = number_format($saldoLaci, 0, ',', '.');

                        throw ValidationException::withMessages([
                            'jumlah' => "Saldo laci kasir tidak mencukupi. Saldo laci saat ini: Rp {$saldoFormatted}.",
                        ]);
                    }
                }
            }

            $transaksi = TransaksiKeuangan::create([
                'jenis' => $jenis,
                'sumber_dana' => $sumberDana,
                'jumlah' => $jumlah,
                'keterangan' => $keterangan,
                'sesi_kas_id' => $sesiKasId,
                'dicatat_oleh' => $aktor->id,
                'is_uji' => $isUji,
            ]);

            LogService::catat(
                aksi: 'catat_keuangan',
                entitas: 'transaksi_keuangan',
                entitasId: $transaksi->id,
                detail: [
                    'jenis' => $jenis->value,
                    'sumber_dana' => $sumberDana->value,
                    'jumlah' => $jumlah,
                    'keterangan' => $keterangan,
                    'sesi_kas_id' => $sesiKasId,
                ],
                pengguna: $aktor,
            );

            return $transaksi->fresh(['dicatatOleh', 'sesiKas']) ?? $transaksi;
        });
    }

    /**
     * Void transaksi keuangan dengan alasan wajib (tanpa menghapus data) (BR-13).
     */
    public function void(TransaksiKeuangan $transaksi, string $alasanVoid, Pengguna $aktor): TransaksiKeuangan
    {
        $alasanVoid = trim($alasanVoid);

        if ($alasanVoid === '') {
            throw ValidationException::withMessages([
                'alasan_void' => 'Alasan void wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($transaksi, $alasanVoid, $aktor): TransaksiKeuangan {
            $terkunci = TransaksiKeuangan::query()
                ->whereKey($transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->dibatalkan_pada !== null) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Transaksi keuangan ini sudah di-void sebelumnya.',
                ]);
            }

            $terkunci->update([
                'dibatalkan_pada' => now(),
                'alasan_void' => $alasanVoid,
            ]);

            LogService::catat(
                aksi: 'void_keuangan',
                entitas: 'transaksi_keuangan',
                entitasId: $terkunci->id,
                detail: [
                    'jenis' => $terkunci->jenis->value,
                    'sumber_dana' => $terkunci->sumber_dana->value,
                    'jumlah' => $terkunci->jumlah,
                    'alasan_void' => $alasanVoid,
                ],
                pengguna: $aktor,
            );

            return $terkunci->fresh(['dicatatOleh', 'sesiKas']) ?? $terkunci;
        });
    }
}
