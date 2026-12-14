<?php

namespace App\Services;

use App\Enums\JenisMutasiStok;
use App\Models\Bahan;
use App\Models\MenuItem;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Resep;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Daftar bahan dengan stok <= stok_minimum.
     *
     * @return Collection<int, Bahan>
     */
    public function bahanMenipis(): Collection
    {
        return Bahan::query()
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('nama')
            ->get();
    }

    /**
     * Hitung HPP per menu = jumlah_pakai x harga_satuan semua bahan resep.
     */
    public function hitungHppMenu(MenuItem $menuItem): int
    {
        $menuItem->loadMissing('resep.bahan');

        $total = 0.0;
        foreach ($menuItem->resep as $baris) {
            if ($baris->bahan !== null) {
                $total += ((float) $baris->jumlah_pakai) * ((int) $baris->bahan->harga_satuan);
            }
        }

        return (int) round($total);
    }

    /**
     * Catat stok masuk manual.
     */
    public function masuk(Bahan $bahan, float $jumlah, ?Pengguna $aktor = null): Bahan
    {
        if ($jumlah <= 0) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah stok masuk harus lebih dari 0.',
            ]);
        }

        return DB::transaction(function () use ($bahan, $jumlah, $aktor): Bahan {
            $terkunci = Bahan::query()->whereKey($bahan->id)->lockForUpdate()->firstOrFail();
            $stokBaru = round(((float) $terkunci->stok) + $jumlah, 3);

            $terkunci->update(['stok' => $stokBaru]);

            MutasiStok::create([
                'bahan_id' => $terkunci->id,
                'jenis' => JenisMutasiStok::Masuk,
                'jumlah' => round($jumlah, 3),
                'pesanan_id' => null,
            ]);

            LogService::catat(
                aksi: 'stok_masuk',
                entitas: 'bahan',
                entitasId: $terkunci->id,
                detail: [
                    'nama' => $terkunci->nama,
                    'jumlah' => $jumlah,
                    'stok_akhir' => $stokBaru,
                ],
                pengguna: $aktor,
            );

            return $terkunci->fresh() ?? $terkunci;
        });
    }

    /**
     * Koreksi stok manual ke nilai stok fisik baru.
     */
    public function koreksi(Bahan $bahan, float $stokBaru, ?Pengguna $aktor = null): Bahan
    {
        return DB::transaction(function () use ($bahan, $stokBaru, $aktor): Bahan {
            $terkunci = Bahan::query()->whereKey($bahan->id)->lockForUpdate()->firstOrFail();
            $selisih = round($stokBaru - ((float) $terkunci->stok), 3);

            $terkunci->update(['stok' => round($stokBaru, 3)]);

            MutasiStok::create([
                'bahan_id' => $terkunci->id,
                'jenis' => JenisMutasiStok::Koreksi,
                'jumlah' => $selisih,
                'pesanan_id' => null,
            ]);

            LogService::catat(
                aksi: 'koreksi_stok',
                entitas: 'bahan',
                entitasId: $terkunci->id,
                detail: [
                    'nama' => $terkunci->nama,
                    'selisih' => $selisih,
                    'stok_akhir' => round($stokBaru, 3),
                ],
                pengguna: $aktor,
            );

            return $terkunci->fresh() ?? $terkunci;
        });
    }

    /**
     * Potong stok bahan sesuai resep x jumlah saat pesanan dikonfirmasi (BR-09).
     * Stok kurang tidak memblokir pesanan.
     */
    public function potong(Pesanan $pesanan): void
    {
        DB::transaction(function () use ($pesanan): void {
            $items = $pesanan->itemPesanan()->get();
            if ($items->isEmpty()) {
                return;
            }

            $resepPerMenu = Resep::query()
                ->whereIn('menu_item_id', $items->pluck('menu_item_id')->unique())
                ->get()
                ->groupBy('menu_item_id');

            /** @var array<int, float> $kebutuhanPerBahan */
            $kebutuhanPerBahan = [];

            foreach ($items as $item) {
                $barisResep = $resepPerMenu->get($item->menu_item_id);
                if ($barisResep === null) {
                    continue;
                }

                foreach ($barisResep as $resep) {
                    $bahanId = (int) $resep->bahan_id;
                    $pakai = ((float) $resep->jumlah_pakai) * ((int) $item->jumlah);
                    $kebutuhanPerBahan[$bahanId] = ($kebutuhanPerBahan[$bahanId] ?? 0.0) + $pakai;
                }
            }

            ksort($kebutuhanPerBahan);

            foreach ($kebutuhanPerBahan as $bahanId => $totalPakai) {
                if ($totalPakai <= 0) {
                    continue;
                }

                $bahan = Bahan::query()->whereKey($bahanId)->lockForUpdate()->first();
                if ($bahan === null) {
                    continue;
                }

                $stokBaru = round(((float) $bahan->stok) - $totalPakai, 3);
                $bahan->update(['stok' => $stokBaru]);

                MutasiStok::create([
                    'bahan_id' => $bahan->id,
                    'jenis' => JenisMutasiStok::KeluarPesanan,
                    'jumlah' => round($totalPakai, 3),
                    'pesanan_id' => $pesanan->id,
                ]);
            }
        });
    }

    /**
     * Kembalikan stok bahan saat pesanan dibatalkan sebelum tiket diterima.
     */
    public function kembalikan(Pesanan $pesanan): void
    {
        DB::transaction(function () use ($pesanan): void {
            $sudahDikembalikan = MutasiStok::query()
                ->where('pesanan_id', $pesanan->id)
                ->where('jenis', JenisMutasiStok::KembaliBatal->value)
                ->exists();

            if ($sudahDikembalikan) {
                return;
            }

            $mutasiKeluar = MutasiStok::query()
                ->where('pesanan_id', $pesanan->id)
                ->where('jenis', JenisMutasiStok::KeluarPesanan->value)
                ->orderBy('bahan_id')
                ->get();

            foreach ($mutasiKeluar as $mutasi) {
                $bahan = Bahan::query()->whereKey($mutasi->bahan_id)->lockForUpdate()->first();
                if ($bahan === null) {
                    continue;
                }

                $jumlahKembali = round((float) $mutasi->jumlah, 3);
                $stokBaru = round(((float) $bahan->stok) + $jumlahKembali, 3);
                $bahan->update(['stok' => $stokBaru]);

                MutasiStok::create([
                    'bahan_id' => $bahan->id,
                    'jenis' => JenisMutasiStok::KembaliBatal,
                    'jumlah' => $jumlahKembali,
                    'pesanan_id' => $pesanan->id,
                ]);
            }
        });
    }
}
