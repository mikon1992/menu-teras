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
use App\Models\Tiket;
use App\Models\VarianMenu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const MAKSIMAL_BARIS_ITEM = 30;

    public function catatPembayaran(Pesanan $pesanan, MetodeBayar $metode, ?Pengguna $aktor = null): Pesanan
    {
        $versi = $pesanan->fresh()?->versi ?? $pesanan->versi;
        $uangDiterima = $metode === MetodeBayar::Tunai ? $pesanan->total : null;
        $kasir = app(CashierService::class);

        if ($pesanan->status === StatusPesanan::MenungguBayar) {
            return $kasir->terimaPembayaran($pesanan, $metode, $uangDiterima, $versi, $aktor);
        }

        return $kasir->tandaiLunas($pesanan, $metode, $versi, $uangDiterima, $aktor);
    }

    /**
     * Buat pesanan baru (dari QR pelanggan atau POS Kasir).
     *
     * @param  array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}>  $items
     */
    public function buat(
        ?Meja $meja,
        string $namaPemesan,
        array $items,
        SumberPesanan $sumber,
        ?Pengguna $aktor = null,
        bool $isUji = false,
    ): Pesanan {
        $namaPemesan = trim($namaPemesan);

        $this->validasiDasarPesanan($namaPemesan, $items);

        return DB::transaction(function () use (
            $meja,
            $namaPemesan,
            $items,
            $sumber,
            $aktor,
            $isUji,
        ): Pesanan {
            $itemSiapSimpan = $this->siapkanDanValidasiItem($items);
            $total = $itemSiapSimpan->sum(fn (array $row): int => $row['harga_satuan'] * $row['jumlah']);

            $nomorPesanan = $this->ambilNomorPesananBerikutnya();

            $status = StatusPesanan::MenungguBayar;
            $statusBayar = StatusBayar::BelumBayar;
            $buatTiket = false;

            if ($sumber === SumberPesanan::Qr && ! Pengaturan::wajibBayarDulu()) {
                $status = StatusPesanan::Dikonfirmasi;
                $statusBayar = StatusBayar::BelumBayar;
                $buatTiket = true;
            }

            $pesanan = Pesanan::create([
                'nomor_pesanan' => $nomorPesanan,
                'meja_id' => $meja?->id,
                'nama_pemesan' => $namaPemesan,
                'sumber' => $sumber,
                'status' => $status,
                'status_bayar' => $statusBayar,
                'metode_bayar' => null,
                'total' => $total,
                'uang_diterima' => null,
                'kembalian' => null,
                'versi' => 1,
                'token_publik' => Pesanan::buatTokenPublikUnik(),
                'kode_pendek' => Pesanan::buatKodePendekUnik(),
                'dibayar_pada' => null,
                'dibayar_oleh' => null,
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

            if ($buatTiket) {
                $this->buatTiketPerStasiun($pesanan);
                $this->setelahKonfirmasi($pesanan);
            }

            LogService::catat(
                aksi: 'buat_pesanan',
                entitas: 'pesanan',
                entitasId: $pesanan->id,
                detail: [
                    'nomor_pesanan' => $pesanan->nomor_pesanan,
                    'meja_id' => $meja?->id,
                    'sumber' => $sumber->value,
                    'status' => $status->value,
                    'status_bayar' => $statusBayar->value,
                    'total' => $total,
                    'is_uji' => $isUji,
                ],
                pengguna: $aktor,
            );

            $pesananSegar = $pesanan->fresh(['itemPesanan', 'tiket', 'meja']) ?? $pesanan;

            if ($buatTiket) {
                DB::afterCommit(fn () => app(SinkronAppsScript::class)->catat('status_pesanan_berubah', $pesananSegar));
            }

            return $pesananSegar;
        });
    }

    /**
     * Ubah item / nama pemesan pada pesanan (menaikkan versi & hitung ulang total).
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

            if (
                $aktor === null
                && ($terkunci->sumber !== SumberPesanan::Qr || $terkunci->status_bayar !== StatusBayar::BelumBayar)
            ) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan yang sudah dibayar atau diproses tidak dapat diubah.',
                ]);
            }

            if ($aktor !== null && $terkunci->status_bayar === StatusBayar::Lunas) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan yang sudah dibayar tidak dapat diubah.',
                ]);
            }

            if ($terkunci->tiket()->where('status', '!=', StatusTiket::Baru->value)->exists()) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan tidak dapat diubah karena tiket sudah diterima dapur.',
                ]);
            }

            $itemSiapSimpan = $this->siapkanDanValidasiItem($items);
            $total = $itemSiapSimpan->sum(fn (array $row): int => $row['harga_satuan'] * $row['jumlah']);
            $perluBuatUlangTiket = $terkunci->status === StatusPesanan::Dikonfirmasi && $terkunci->tiket()->exists();

            if ($perluBuatUlangTiket) {
                $this->setelahBatal($terkunci, true);
            }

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

            $versiBaru = $terkunci->versi + 1;

            $terkunci->update([
                'nama_pemesan' => $namaPemesan,
                'total' => $total,
                'versi' => $versiBaru,
            ]);

            if ($perluBuatUlangTiket) {
                $terkunci->tiket()->delete();
                $this->buatTiketPerStasiun($terkunci);
                $this->setelahKonfirmasi($terkunci);
            }

            LogService::catat(
                aksi: 'ubah_pesanan',
                entitas: 'pesanan',
                entitasId: $terkunci->id,
                detail: [
                    'nomor_pesanan' => $terkunci->nomor_pesanan,
                    'alasan' => $alasan,
                    'total' => $total,
                    'versi' => $versiBaru,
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

            if (
                $aktor === null
                && ($terkunci->sumber !== SumberPesanan::Qr || $terkunci->status_bayar !== StatusBayar::BelumBayar)
            ) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan yang sudah dibayar atau diproses tidak dapat dibatalkan oleh pelanggan.',
                ]);
            }

            $tiketSudahDiterima = $terkunci->tiket()
                ->where('status', '!=', StatusTiket::Baru->value)
                ->exists();

            if ($aktor === null && $tiketSudahDiterima) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan tidak dapat dibatalkan karena tiket sudah diterima atau diproses dapur.',
                ]);
            }

            $perluKembalikanStok = $terkunci->status === StatusPesanan::Dikonfirmasi
                && $terkunci->tiket()->exists()
                && ! $tiketSudahDiterima;
            $uangDikembalikanManual = $terkunci->status_bayar === StatusBayar::Lunas;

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
                    'uang_dikembalikan_manual' => $uangDikembalikanManual,
                    'total_dikembalikan' => $uangDikembalikanManual ? $terkunci->total : 0,
                ],
                pengguna: $aktor,
            );

            $pesananSegar = $terkunci->fresh(['itemPesanan', 'tiket', 'meja']) ?? $terkunci;
            DB::afterCommit(fn () => app(SinkronAppsScript::class)->catat('pesanan_dibatalkan', $pesananSegar));

            return $pesananSegar;
        });
    }

    /**
     * Pesanan menjadi selesai bila semua tiketnya sudah diantar.
     */
    public function cekSelesai(Pesanan $pesanan, ?Pengguna $aktor = null, bool $catatSinkron = true): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $aktor, $catatSinkron): Pesanan {
            $terkunci = Pesanan::query()
                ->whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $terkunci->status === StatusPesanan::Dikonfirmasi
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

                $pesananSegar = $terkunci->fresh(['itemPesanan', 'tiket', 'meja']) ?? $terkunci;
                if ($catatSinkron) {
                    DB::afterCommit(fn () => app(SinkronAppsScript::class)->catat('status_pesanan_berubah', $pesananSegar));
                }

                return $pesananSegar;
            }

            return $terkunci->fresh(['itemPesanan', 'tiket', 'meja']) ?? $terkunci;
        });
    }

    public function buatTiketPerStasiun(Pesanan $pesanan): void
    {
        if (
            $pesanan->status_bayar !== StatusBayar::Lunas
            && ! ($pesanan->sumber === SumberPesanan::Qr && ! Pengaturan::wajibBayarDulu())
        ) {
            throw ValidationException::withMessages([
                'pesanan' => 'Tiket hanya dapat dibuat setelah pembayaran diterima.',
            ]);
        }

        if ($pesanan->tiket()->exists()) {
            return;
        }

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

    public function jalankanHookKonfirmasi(Pesanan $pesanan): void
    {
        $this->setelahKonfirmasi($pesanan);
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

        if (mb_strlen($namaPemesan) > 100) {
            throw ValidationException::withMessages([
                'nama_pemesan' => 'Nama pemesan maksimal 100 karakter.',
            ]);
        }

        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal harus memesan 1 item.',
            ]);
        }

        if (count($items) > self::MAKSIMAL_BARIS_ITEM) {
            throw ValidationException::withMessages([
                'items' => 'Maksimal '.self::MAKSIMAL_BARIS_ITEM.' baris item dalam satu pesanan.',
            ]);
        }
    }

    /**
     * Validasi aktif/sold_out/varian dan bekukan nama + harga item.
     *
     * @param  array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}>  $items
     * @return Collection<int, array{menu_item_id: int, varian_id: int|null, nama_item: string, nama_varian: string|null, jumlah: int, harga_satuan: int, catatan: string|null}>
     */
    private function siapkanDanValidasiItem(array $items): Collection
    {
        return collect($items)->values()->map(function (array $row, int $index): array {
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

    protected function setelahKonfirmasi(Pesanan $pesanan): void
    {
        if (class_exists(StockService::class)) {
            app(StockService::class)->potong($pesanan);
        }
    }

    protected function setelahBatal(Pesanan $pesanan, bool $kembalikanStok): void
    {
        if ($kembalikanStok && class_exists(StockService::class)) {
            app(StockService::class)->kembalikan($pesanan);
        }
    }
}
