<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Models\ItemPesanan;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\SesiKas;
use App\Models\Tiket;
use App\Models\VarianMenu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Buat pesanan baru (dari QR pelanggan atau POS Kasir).
     *
     * @param  array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}>  $items
     */
    public function buat(
        Meja $meja,
        string $namaPemesan,
        array $items,
        SumberPesanan $sumber,
        ?Pengguna $aktor = null,
        ?int $sesiKasId = null,
        bool $isUji = false,
    ): Pesanan {
        $namaPemesan = trim($namaPemesan);

        $this->validasiDasarPesanan($namaPemesan, $items);

        return DB::transaction(function () use ($meja, $namaPemesan, $items, $sumber, $aktor, $sesiKasId, $isUji): Pesanan {
            $itemSiapSimpan = $this->siapkanDanValidasiItem($items);
            $total = $itemSiapSimpan->sum(fn (array $row): int => $row['harga_satuan'] * $row['jumlah']);

            $nomorPesanan = $this->ambilNomorPesananBerikutnya();

            $pesanan = Pesanan::create([
                'nomor_pesanan' => $nomorPesanan,
                'meja_id' => $meja->id,
                'nama_pemesan' => $namaPemesan,
                'sumber' => $sumber,
                'status' => $sumber === SumberPesanan::Kasir
                    ? StatusPesanan::Dikonfirmasi
                    : StatusPesanan::MenungguKonfirmasi,
                'status_bayar' => StatusBayar::BelumBayar,
                'metode_bayar' => null,
                'total' => $total,
                'sesi_kas_id' => $sesiKasId,
                'dibuat_oleh' => $sumber === SumberPesanan::Kasir ? $aktor?->id : null,
                'alasan_batal' => null,
                'is_uji' => $isUji,
            ]);

            foreach ($itemSiapSimpan as $row) {
                ItemPesanan::create([
                    'pesanan_id' => $pesanan->id,
                    'tiket_id' => null,
                    'menu_item_id' => $row['menu_item_id'],
                    'varian_id' => $row['varian_id'],
                    'nama_item' => $row['nama_item'],
                    'nama_varian' => $row['nama_varian'],
                    'jumlah' => $row['jumlah'],
                    'harga_satuan' => $row['harga_satuan'],
                    'catatan' => $row['catatan'],
                ]);
            }

            if ($sumber === SumberPesanan::Kasir) {
                $this->buatTiketPerStasiun($pesanan);
                $this->setelahKonfirmasi($pesanan);
            }

            LogService::catat(
                aksi: 'buat_pesanan',
                entitas: 'pesanan',
                entitasId: $pesanan->id,
                detail: [
                    'nomor_pesanan' => $pesanan->nomor_pesanan,
                    'meja_id' => $meja->id,
                    'sumber' => $sumber->value,
                    'total' => $total,
                ],
                pengguna: $aktor,
            );

            return $pesanan->fresh(['itemPesanan', 'tiket', 'meja']) ?? $pesanan;
        });
    }

    /**
     * Konfirmasi pesanan menunggu_konfirmasi dan buat tiket per stasiun.
     */
    public function konfirmasi(Pesanan $pesanan, ?Pengguna $aktor = null): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $aktor): Pesanan {
            $terkunci = Pesanan::query()
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status !== StatusPesanan::MenungguKonfirmasi) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Hanya pesanan berstatus menunggu konfirmasi yang dapat dikonfirmasi.',
                ]);
            }

            $terkunci->update([
                'status' => StatusPesanan::Dikonfirmasi,
            ]);

            $this->buatTiketPerStasiun($terkunci);
            $this->setelahKonfirmasi($terkunci);

            LogService::catat(
                aksi: 'konfirmasi_pesanan',
                entitas: 'pesanan',
                entitasId: $terkunci->id,
                detail: [
                    'nomor_pesanan' => $terkunci->nomor_pesanan,
                ],
                pengguna: $aktor,
            );

            return $terkunci->fresh(['itemPesanan', 'tiket', 'meja']) ?? $terkunci;
        });
    }

    /**
     * Ubah item / nama pemesan pada pesanan.
     *
     * @param  array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}>  $items
     */
    public function ubah(
        Pesanan $pesanan,
        string $namaPemesan,
        array $items,
        ?string $alasan = null,
        ?Pengguna $aktor = null,
    ): Pesanan {
        $namaPemesan = trim($namaPemesan);
        $alasan = $alasan !== null ? trim($alasan) : null;

        $this->validasiDasarPesanan($namaPemesan, $items);

        if ($aktor !== null && ($alasan === null || $alasan === '')) {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan perubahan pesanan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($pesanan, $namaPemesan, $items, $alasan, $aktor): Pesanan {
            $terkunci = Pesanan::query()
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($terkunci->status, [StatusPesanan::Dibatalkan, StatusPesanan::Selesai], true)) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.',
                ]);
            }

            $itemSiapSimpan = $this->siapkanDanValidasiItem($items);
            $total = $itemSiapSimpan->sum(fn (array $row): int => $row['harga_satuan'] * $row['jumlah']);

            $terkunci->itemPesanan()->delete();

            foreach ($itemSiapSimpan as $row) {
                ItemPesanan::create([
                    'pesanan_id' => $terkunci->id,
                    'tiket_id' => null,
                    'menu_item_id' => $row['menu_item_id'],
                    'varian_id' => $row['varian_id'],
                    'nama_item' => $row['nama_item'],
                    'nama_varian' => $row['nama_varian'],
                    'jumlah' => $row['jumlah'],
                    'harga_satuan' => $row['harga_satuan'],
                    'catatan' => $row['catatan'],
                ]);
            }

            $terkunci->update([
                'nama_pemesan' => $namaPemesan,
                'total' => $total,
            ]);

            if ($terkunci->status === StatusPesanan::Dikonfirmasi) {
                $terkunci->tiket()->delete();
                $this->buatTiketPerStasiun($terkunci);
            }

            LogService::catat(
                aksi: 'ubah_pesanan',
                entitas: 'pesanan',
                entitasId: $terkunci->id,
                detail: [
                    'nomor_pesanan' => $terkunci->nomor_pesanan,
                    'alasan' => $alasan,
                    'total' => $total,
                ],
                pengguna: $aktor,
            );

            return $terkunci->fresh(['itemPesanan', 'tiket', 'meja']) ?? $terkunci;
        });
    }

    /**
     * Batalkan pesanan dengan alasan (wajib untuk Kasir/Owner).
     */
    public function batal(Pesanan $pesanan, ?string $alasan = null, ?Pengguna $aktor = null): Pesanan
    {
        $alasan = $alasan !== null ? trim($alasan) : null;

        if ($aktor !== null && ($alasan === null || $alasan === '')) {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        $alasanFinal = ($alasan !== null && $alasan !== '')
            ? $alasan
            : 'Dibatalkan oleh pelanggan';

        return DB::transaction(function () use ($pesanan, $alasanFinal, $aktor): Pesanan {
            $terkunci = Pesanan::query()
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($terkunci->status, [StatusPesanan::Dibatalkan, StatusPesanan::Selesai], true)) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan sudah berstatus selesai atau dibatalkan.',
                ]);
            }

            $statusSebelumBatal = $terkunci->status;
            $tiketBelumDiterima = $terkunci->tiket()->exists()
                && ! $terkunci->tiket()->where('status', '!=', StatusTiket::Baru->value)->exists();
            $perluKembalikanStok = $statusSebelumBatal === StatusPesanan::Dikonfirmasi && $tiketBelumDiterima;

            $terkunci->update([
                'status' => StatusPesanan::Dibatalkan,
                'alasan_batal' => $alasanFinal,
            ]);

            $this->setelahBatal($terkunci, $perluKembalikanStok);

            LogService::catat(
                aksi: 'batal_pesanan',
                entitas: 'pesanan',
                entitasId: $terkunci->id,
                detail: [
                    'nomor_pesanan' => $terkunci->nomor_pesanan,
                    'alasan' => $alasanFinal,
                    'kembalikan_stok' => $perluKembalikanStok,
                ],
                pengguna: $aktor,
            );

            return $terkunci->fresh(['itemPesanan', 'tiket', 'meja']) ?? $terkunci;
        });
    }

    /**
     * Catat pembayaran pesanan (tunai atau transfer) menjadi lunas.
     */
    public function catatPembayaran(Pesanan $pesanan, MetodeBayar $metodeBayar, ?Pengguna $aktor = null): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $metodeBayar, $aktor): Pesanan {
            $terkunci = Pesanan::query()
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status === StatusPesanan::Dibatalkan) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan yang dibatalkan tidak dapat dibayar.',
                ]);
            }

            $sesiTerbuka = SesiKas::query()
                ->whereNull('waktu_tutup')
                ->orderByDesc('id')
                ->first();

            $terkunci->update([
                'metode_bayar' => $metodeBayar,
                'status_bayar' => StatusBayar::Lunas,
                'sesi_kas_id' => $sesiTerbuka !== null ? $sesiTerbuka->id : $terkunci->sesi_kas_id,
            ]);

            LogService::catat(
                aksi: 'catat_pembayaran',
                entitas: 'pesanan',
                entitasId: $terkunci->id,
                detail: [
                    'nomor_pesanan' => $terkunci->nomor_pesanan,
                    'metode_bayar' => $metodeBayar->value,
                    'total' => $terkunci->total,
                ],
                pengguna: $aktor,
            );

            return $this->cekSelesai($terkunci, $aktor);
        });
    }

    /**
     * Pesanan menjadi selesai bila semua tiketnya diantar DAN status_bayar lunas.
     */
    public function cekSelesai(Pesanan $pesanan, ?Pengguna $aktor = null): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $aktor): Pesanan {
            $terkunci = Pesanan::query()
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $terkunci->status === StatusPesanan::Dikonfirmasi
                && $terkunci->status_bayar === StatusBayar::Lunas
                && $terkunci->tiket()->exists()
                && ! $terkunci->tiket()->where('status', '!=', StatusTiket::Diantar->value)->exists()
            ) {
                $terkunci->update([
                    'status' => StatusPesanan::Selesai,
                ]);

                LogService::catat(
                    aksi: 'selesai_pesanan',
                    entitas: 'pesanan',
                    entitasId: $terkunci->id,
                    detail: [
                        'nomor_pesanan' => $terkunci->nomor_pesanan,
                    ],
                    pengguna: $aktor,
                );
            }

            return $terkunci->fresh(['itemPesanan', 'tiket', 'meja']) ?? $terkunci;
        });
    }

    /**
     * @param  array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}>  $items
     */
    private function validasiDasarPesanan(string $namaPemesan, array $items): void
    {
        if ($namaPemesan === '') {
            throw ValidationException::withMessages([
                'nama_pemesan' => 'Nama pemesan wajib diisi.',
            ]);
        }

        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal harus memesan 1 item.',
            ]);
        }
    }

    /**
     * Validasi BR-02 (sold_out & aktif) dan bekukan nama + harga item.
     *
     * @param  array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}>  $items
     * @return Collection<int, array{menu_item_id: int, varian_id: int|null, nama_item: string, nama_varian: string|null, jumlah: int, harga_satuan: int, catatan: string|null}>
     */
    private function siapkanDanValidasiItem(array $items): Collection
    {
        return collect($items)->map(function (array $row, int $index): array {
            $jumlah = (int) $row['jumlah'];
            if ($jumlah < 1) {
                throw ValidationException::withMessages([
                    "items.{$index}.jumlah" => 'Jumlah item minimal 1.',
                ]);
            }

            /** @var MenuItem|null $menuItem */
            $menuItem = MenuItem::query()->find($row['menu_item_id']);

            if ($menuItem === null || ! $menuItem->aktif) {
                throw ValidationException::withMessages([
                    "items.{$index}.menu_item_id" => 'Menu tidak tersedia.',
                ]);
            }

            if ($menuItem->sold_out) {
                throw ValidationException::withMessages([
                    "items.{$index}.menu_item_id" => "Menu {$menuItem->nama} sedang habis (sold out).",
                ]);
            }

            $varian = null;
            if (! empty($row['varian_id'])) {
                /** @var VarianMenu|null $varian */
                $varian = VarianMenu::query()
                    ->where('id', $row['varian_id'])
                    ->where('menu_item_id', $menuItem->id)
                    ->first();

                if ($varian === null) {
                    throw ValidationException::withMessages([
                        "items.{$index}.varian_id" => "Varian untuk {$menuItem->nama} tidak valid.",
                    ]);
                }
            }

            $hargaSatuan = (int) $menuItem->harga + ($varian !== null ? (int) $varian->tambahan_harga : 0);

            return [
                'menu_item_id' => $menuItem->id,
                'varian_id' => $varian?->id,
                'nama_item' => $menuItem->nama,
                'nama_varian' => $varian?->nama,
                'jumlah' => $jumlah,
                'harga_satuan' => $hargaSatuan,
                'catatan' => isset($row['catatan']) && trim((string) $row['catatan']) !== ''
                    ? trim((string) $row['catatan'])
                    : null,
            ];
        });
    }

    private function ambilNomorPesananBerikutnya(): string
    {
        $pengaturan = Pengaturan::query()
            ->where('kunci', 'nomor_pesanan_terakhir')
            ->lockForUpdate()
            ->first();

        if ($pengaturan === null) {
            $pengaturan = Pengaturan::create([
                'kunci' => 'nomor_pesanan_terakhir',
                'nilai' => '100',
            ]);
            $pengaturan = Pengaturan::query()
                ->whereKey($pengaturan->id)
                ->lockForUpdate()
                ->firstOrFail();
        }

        $angkaBerikutnya = ((int) $pengaturan->nilai) + 1;
        $pengaturan->update(['nilai' => (string) $angkaBerikutnya]);

        return 'ORD-'.str_pad((string) $angkaBerikutnya, 4, '0', STR_PAD_LEFT);
    }

    private function buatTiketPerStasiun(Pesanan $pesanan): void
    {
        $itemList = $pesanan->itemPesanan()->with('menuItem')->get();
        $sekarang = now();

        $grupStasiun = $itemList->groupBy(fn (ItemPesanan $item): string => $item->menuItem->stasiun->value);

        foreach ($grupStasiun as $stasiun => $itemsStasiun) {
            $tiket = Tiket::create([
                'pesanan_id' => $pesanan->id,
                'stasiun' => $stasiun,
                'status' => StatusTiket::Baru,
                'waktu_baru' => $sekarang,
            ]);

            ItemPesanan::query()
                ->whereIn('id', $itemsStasiun->pluck('id'))
                ->update(['tiket_id' => $tiket->id]);
        }
    }

    /**
     * Hook setelah pesanan dikonfirmasi dan tiket dibuat.
     * Pemotongan stok (StockService) dan notifikasi Telegram (TelegramService) akan dihubungkan di sini pada modul berikutnya.
     */
    protected function setelahKonfirmasi(Pesanan $pesanan): void
    {
        // Hook untuk StockService & TelegramService pada prompt berikutnya.
    }

    /**
     * Hook setelah pesanan dibatalkan (void).
     * Pengembalian stok (StockService) bila tiket belum diterima akan dihubungkan di sini pada modul berikutnya.
     */
    protected function setelahBatal(Pesanan $pesanan, bool $kembalikanStok): void
    {
        // Hook untuk StockService::kembalikanStok($pesanan) pada prompt berikutnya.
    }
}
