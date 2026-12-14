<?php

namespace App\Services;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\SumberDana;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\SesiKas;
use App\Models\TransaksiKeuangan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashService
{
    public function sesiTerbuka(): ?SesiKas
    {
        return SesiKas::query()
            ->whereNull('waktu_tutup')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Buka sesi kas baru. Hanya boleh ada satu sesi kas terbuka (BR-08, AC-15).
     */
    public function buka(int $modalAwal, Pengguna $kasir, bool $isUji = false): SesiKas
    {
        if ($modalAwal < 0) {
            throw ValidationException::withMessages([
                'modal_awal' => 'Modal awal tidak boleh bernilai negatif.',
            ]);
        }

        return DB::transaction(function () use ($modalAwal, $kasir, $isUji): SesiKas {
            // Kunci baris sesi kas terbuka untuk mencegah dua sesi terbuka bersamaan
            $sudahAda = SesiKas::query()
                ->whereNull('waktu_tutup')
                ->lockForUpdate()
                ->exists();

            if ($sudahAda) {
                throw ValidationException::withMessages([
                    'sesi_kas' => 'Masih ada sesi kas yang terbuka. Tutup sesi kas terlebih dahulu.',
                ]);
            }

            $sesi = SesiKas::create([
                'kasir_id' => $kasir->id,
                'modal_awal' => $modalAwal,
                'uang_fisik' => null,
                'selisih' => null,
                'waktu_buka' => now(),
                'waktu_tutup' => null,
                'is_uji' => $isUji,
            ]);

            LogService::catat(
                aksi: 'buka_kas',
                entitas: 'sesi_kas',
                entitasId: $sesi->id,
                detail: [
                    'modal_awal' => $modalAwal,
                    'is_uji' => $isUji,
                ],
                pengguna: $kasir,
            );

            return $sesi;
        });
    }

    /**
     * Hitung saldo laci yang seharusnya untuk satu sesi kas.
     */
    public function saldoSeharusnya(SesiKas $sesi): int
    {
        $pembayaranTunai = (int) Pesanan::query()
            ->where('sesi_kas_id', $sesi->id)
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('status_bayar', StatusBayar::Lunas->value)
            ->where('metode_bayar', MetodeBayar::Tunai->value)
            ->sum('total');

        $setoranModal = (int) TransaksiKeuangan::query()
            ->where('sesi_kas_id', $sesi->id)
            ->whereNull('dibatalkan_pada')
            ->where('sumber_dana', SumberDana::LaciKasir->value)
            ->where('jenis', JenisTransaksiKeuangan::Modal->value)
            ->sum('jumlah');

        $pengeluaranLaci = (int) TransaksiKeuangan::query()
            ->where('sesi_kas_id', $sesi->id)
            ->whereNull('dibatalkan_pada')
            ->where('sumber_dana', SumberDana::LaciKasir->value)
            ->whereIn('jenis', [
                JenisTransaksiKeuangan::Pengeluaran->value,
                JenisTransaksiKeuangan::Hpp->value,
                JenisTransaksiKeuangan::Prive->value,
            ])
            ->sum('jumlah');

        return (int) $sesi->modal_awal + $pembayaranTunai + $setoranModal - $pengeluaranLaci;
    }

    /**
     * Daftar pesanan transfer lunas yang belum memiliki bukti transfer (BR-07).
     *
     * @return Collection<int, Pesanan>
     */
    public function pesananTransferTanpaBukti(SesiKas $sesi): Collection
    {
        return Pesanan::query()
            ->where(function ($query) use ($sesi): void {
                $query->where('sesi_kas_id', $sesi->id)
                    ->orWhereNull('sesi_kas_id');
            })
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('status_bayar', StatusBayar::Lunas->value)
            ->where('metode_bayar', MetodeBayar::Transfer->value)
            ->whereDoesntHave('buktiTransfer')
            ->with('meja')
            ->orderBy('id')
            ->get();
    }

    /**
     * Tutup sesi kas terbuka dan hitung selisih kas (BR-07, BR-08, AC-11).
     */
    public function tutup(SesiKas $sesi, int $uangFisik, Pengguna $kasir): SesiKas
    {
        if ($uangFisik < 0) {
            throw ValidationException::withMessages([
                'uang_fisik' => 'Uang fisik tidak boleh bernilai negatif.',
            ]);
        }

        return DB::transaction(function () use ($sesi, $uangFisik, $kasir): SesiKas {
            $terkunci = SesiKas::query()
                ->whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->waktu_tutup !== null) {
                throw ValidationException::withMessages([
                    'sesi_kas' => 'Sesi kas yang sudah ditutup tidak dapat diubah.',
                ]);
            }

            $tanpaBukti = $this->pesananTransferTanpaBukti($terkunci);
            if ($tanpaBukti->isNotEmpty()) {
                $daftarNomor = $tanpaBukti->pluck('nomor_pesanan')->implode(', ');

                throw ValidationException::withMessages([
                    'bukti_transfer' => "Masih ada pesanan transfer lunas tanpa bukti transfer: {$daftarNomor}.",
                ]);
            }

            $saldoSeharusnya = $this->saldoSeharusnya($terkunci);
            $selisih = $uangFisik - $saldoSeharusnya;

            $terkunci->update([
                'uang_fisik' => $uangFisik,
                'selisih' => $selisih,
                'waktu_tutup' => now(),
            ]);

            LogService::catat(
                aksi: 'tutup_kas',
                entitas: 'sesi_kas',
                entitasId: $terkunci->id,
                detail: [
                    'uang_fisik' => $uangFisik,
                    'saldo_seharusnya' => $saldoSeharusnya,
                    'selisih' => $selisih,
                ],
                pengguna: $kasir,
            );

            return $terkunci->fresh(['kasir']) ?? $terkunci;
        });
    }
}
