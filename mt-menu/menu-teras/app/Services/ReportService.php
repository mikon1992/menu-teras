<?php

namespace App\Services;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\SumberDana;
use App\Models\Bahan;
use App\Models\ItemPesanan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\SesiKas;
use App\Models\TransaksiKeuangan;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(
        private readonly CashService $cashService,
    ) {}

    /**
     * RPT-01: Laporan Laba-Rugi dengan perbandingan proporsional periode sebelumnya.
     *
     * @return array<string, mixed>
     */
    public function labaRugi(string $tanggalMulai, string $tanggalSelesai): array
    {
        $mulai = CarbonImmutable::parse($tanggalMulai, 'Asia/Jakarta')->startOfDay();
        $selesai = CarbonImmutable::parse($tanggalSelesai, 'Asia/Jakarta')->endOfDay();

        $jumlahHari = (int) $mulai->startOfDay()->diffInDays($selesai->startOfDay()) + 1;
        $sebelumSelesai = $mulai->subDay()->endOfDay();
        $sebelumMulai = $mulai->subDays($jumlahHari)->startOfDay();

        $periodeIni = $this->hitungPeriodeLabaRugi($mulai, $selesai);
        $periodeSebelum = $this->hitungPeriodeLabaRugi($sebelumMulai, $sebelumSelesai);

        $harian = $this->rincianHarianLabaRugi($mulai, $selesai);

        return [
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'jumlah_hari' => $jumlahHari,
            'sebelum_mulai' => $sebelumMulai->toDateString(),
            'sebelum_selesai' => $sebelumSelesai->toDateString(),
            'periode_ini' => $periodeIni,
            'periode_sebelum' => $periodeSebelum,
            'selisih_laba' => $periodeIni['laba_bersih'] - $periodeSebelum['laba_bersih'],
            'selisih_pendapatan' => $periodeIni['pendapatan'] - $periodeSebelum['pendapatan'],
            'harian' => $harian,
        ];
    }

    /**
     * RPT-02: Laporan Arus Kas per tanggal dengan saldo awal dan akhir tiap sumber dana.
     *
     * @return array<string, mixed>
     */
    public function arusKas(
        string $tanggalMulai,
        string $tanggalSelesai,
        ?string $sumberDana = null,
        ?string $jenis = null,
    ): array {
        $mulai = CarbonImmutable::parse($tanggalMulai, 'Asia/Jakarta')->startOfDay();
        $selesai = CarbonImmutable::parse($tanggalSelesai, 'Asia/Jakarta')->endOfDay();

        $saldoAwalLaci = $this->hitungSaldoSebelumTanggal($mulai, SumberDana::LaciKasir);
        $saldoAwalBank = $this->hitungSaldoSebelumTanggal($mulai, SumberDana::RekeningBank);

        $pesananList = Pesanan::query()
            ->where('is_uji', false)
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('status_bayar', StatusBayar::Lunas->value)
            ->whereBetween('created_at', [$mulai, $selesai])
            ->get();

        $transaksiList = TransaksiKeuangan::query()
            ->where('is_uji', false)
            ->whereNull('dibatalkan_pada')
            ->whereBetween('created_at', [$mulai, $selesai])
            ->get();

        $pesananPerTanggal = $pesananList->groupBy(
            fn (Pesanan $p): string => $p->created_at !== null
                ? $p->created_at->timezone('Asia/Jakarta')->toDateString()
                : $mulai->toDateString(),
        );

        $transaksiPerTanggal = $transaksiList->groupBy(
            fn (TransaksiKeuangan $t): string => $t->created_at !== null
                ? $t->created_at->timezone('Asia/Jakarta')->toDateString()
                : $mulai->toDateString(),
        );

        $barisHarian = [];
        $berjalanLaci = $saldoAwalLaci;
        $berjalanBank = $saldoAwalBank;

        foreach (CarbonPeriod::create($mulai->toDateString(), $selesai->toDateString()) as $hari) {
            $tgl = $hari->format('Y-m-d');
            /** @var Collection<int, Pesanan> $pesananHari */
            $pesananHari = $pesananPerTanggal->get($tgl, collect());
            /** @var Collection<int, TransaksiKeuangan> $trxHari */
            $trxHari = $transaksiPerTanggal->get($tgl, collect());

            $masukTunai = ($jenis === null || $jenis === '' || $jenis === 'penjualan_tunai')
                ? (int) $pesananHari->where('metode_bayar', MetodeBayar::Tunai)->sum('total')
                : 0;

            $masukTransfer = ($jenis === null || $jenis === '' || $jenis === 'penjualan_transfer')
                ? (int) $pesananHari->where('metode_bayar', MetodeBayar::Transfer)->sum('total')
                : 0;

            $trxFiltered = ($jenis !== null && $jenis !== '')
                ? $trxHari->filter(fn (TransaksiKeuangan $t): bool => $t->jenis->value === $jenis)
                : $trxHari;

            $modalLaci = (int) $trxFiltered
                ->where('sumber_dana', SumberDana::LaciKasir)
                ->where('jenis', JenisTransaksiKeuangan::Modal)
                ->sum('jumlah');

            $keluarLaci = (int) $trxFiltered
                ->where('sumber_dana', SumberDana::LaciKasir)
                ->whereIn('jenis', [
                    JenisTransaksiKeuangan::Pengeluaran,
                    JenisTransaksiKeuangan::Hpp,
                    JenisTransaksiKeuangan::Prive,
                ])
                ->sum('jumlah');

            $modalBank = (int) $trxFiltered
                ->where('sumber_dana', SumberDana::RekeningBank)
                ->where('jenis', JenisTransaksiKeuangan::Modal)
                ->sum('jumlah');

            $keluarBank = (int) $trxFiltered
                ->where('sumber_dana', SumberDana::RekeningBank)
                ->whereIn('jenis', [
                    JenisTransaksiKeuangan::Pengeluaran,
                    JenisTransaksiKeuangan::Hpp,
                    JenisTransaksiKeuangan::Prive,
                ])
                ->sum('jumlah');

            $awalLaci = $berjalanLaci;
            $akhirLaci = $awalLaci + $masukTunai + $modalLaci - $keluarLaci;
            $berjalanLaci = $akhirLaci;

            $awalBank = $berjalanBank;
            $akhirBank = $awalBank + $masukTransfer + $modalBank - $keluarBank;
            $berjalanBank = $akhirBank;

            $barisHarian[] = [
                'tanggal' => $tgl,
                'laci_awal' => $awalLaci,
                'laci_masuk' => $masukTunai + $modalLaci,
                'laci_keluar' => $keluarLaci,
                'laci_akhir' => $akhirLaci,
                'bank_awal' => $awalBank,
                'bank_masuk' => $masukTransfer + $modalBank,
                'bank_keluar' => $keluarBank,
                'bank_akhir' => $akhirBank,
            ];
        }

        return [
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'sumber_dana' => $sumberDana ?? '',
            'jenis' => $jenis ?? '',
            'baris' => $barisHarian,
        ];
    }

    /**
     * RPT-03: Analitik Penjualan (menu terlaris, jam ramai WIB, persentase metode bayar).
     *
     * @return array<string, mixed>
     */
    public function analitikPenjualan(string $tanggalMulai, string $tanggalSelesai, ?int $kategoriId = null): array
    {
        $mulai = CarbonImmutable::parse($tanggalMulai, 'Asia/Jakarta')->startOfDay();
        $selesai = CarbonImmutable::parse($tanggalSelesai, 'Asia/Jakarta')->endOfDay();

        $pesananList = Pesanan::query()
            ->where('is_uji', false)
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('status_bayar', StatusBayar::Lunas->value)
            ->whereBetween('created_at', [$mulai, $selesai])
            ->with(['itemPesanan.menuItem'])
            ->get();

        $itemSemua = $pesananList->flatMap(fn (Pesanan $p) => $p->itemPesanan);
        if ($kategoriId !== null) {
            $itemSemua = $itemSemua->filter(
                fn (ItemPesanan $item): bool => $item->menuItem->kategori_id === $kategoriId,
            );
        }

        $menuTerlaris = $itemSemua
            ->groupBy('nama_item')
            ->map(function (Collection $grup, string $nama): array {
                return [
                    'nama_item' => $nama,
                    'jumlah' => (int) $grup->sum('jumlah'),
                    'omzet' => (int) $grup->sum(fn (ItemPesanan $i): int => $i->jumlah * $i->harga_satuan),
                ];
            })
            ->sortByDesc('jumlah')
            ->values()
            ->all();

        // Jam ramai (WIB) dikelompokkan via Carbon/Collection
        $pesananPerJam = $pesananList->groupBy(
            fn (Pesanan $p): string => $p->created_at !== null
                ? $p->created_at->timezone('Asia/Jakarta')->format('H')
                : '00',
        );

        $jamRamai = [];
        for ($jam = 0; $jam <= 23; $jam++) {
            $kodeJam = str_pad((string) $jam, 2, '0', STR_PAD_LEFT);
            /** @var Collection<int, Pesanan> $grupJam */
            $grupJam = $pesananPerJam->get($kodeJam, collect());
            $jamRamai[] = [
                'jam' => $kodeJam.':00',
                'jumlah_pesanan' => $grupJam->count(),
                'omzet' => (int) $grupJam->sum('total'),
            ];
        }

        $totalOrder = $pesananList->count();
        $countTunai = $pesananList->where('metode_bayar', MetodeBayar::Tunai)->count();
        $countTransfer = $pesananList->where('metode_bayar', MetodeBayar::Transfer)->count();

        $persentaseMetode = [
            'total_pesanan' => $totalOrder,
            'tunai_jumlah' => $countTunai,
            'tunai_persen' => $totalOrder > 0 ? round(($countTunai / $totalOrder) * 100, 1) : 0.0,
            'transfer_jumlah' => $countTransfer,
            'transfer_persen' => $totalOrder > 0 ? round(($countTransfer / $totalOrder) * 100, 1) : 0.0,
        ];

        return [
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'kategori_id' => $kategoriId,
            'menu_terlaris' => $menuTerlaris,
            'jam_ramai' => $jamRamai,
            'metode_bayar' => $persentaseMetode,
        ];
    }

    /**
     * RPT-04: Riwayat Selisih Tutup Kas.
     *
     * @return array<string, mixed>
     */
    public function riwayatSelisihKas(string $tanggalMulai, string $tanggalSelesai, ?int $kasirId = null): array
    {
        $mulai = CarbonImmutable::parse($tanggalMulai, 'Asia/Jakarta')->startOfDay();
        $selesai = CarbonImmutable::parse($tanggalSelesai, 'Asia/Jakarta')->endOfDay();

        $query = SesiKas::query()
            ->where('is_uji', false)
            ->whereNotNull('waktu_tutup')
            ->whereBetween('waktu_buka', [$mulai, $selesai])
            ->with('kasir')
            ->orderByDesc('waktu_tutup');

        if ($kasirId !== null) {
            $query->where('kasir_id', $kasirId);
        }

        $baris = $query->get()->map(function (SesiKas $sesi): array {
            $saldoSeharusnya = $this->cashService->saldoSeharusnya($sesi);
            $selisih = (int) ($sesi->selisih ?? ((int) $sesi->uang_fisik - $saldoSeharusnya));

            return [
                'id' => $sesi->id,
                'kasir' => $sesi->kasir->nama,
                'waktu_buka' => $sesi->waktu_buka->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'waktu_tutup' => $sesi->waktu_tutup?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-',
                'modal_awal' => (int) $sesi->modal_awal,
                'saldo_seharusnya' => $saldoSeharusnya,
                'uang_fisik' => (int) $sesi->uang_fisik,
                'selisih' => $selisih,
                'status_selisih' => $selisih < 0 ? 'minus' : ($selisih > 0 ? 'plus' : 'pas'),
            ];
        })->all();

        $daftarKasir = Pengguna::query()->orderBy('nama')->get();

        return [
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'kasir_id' => $kasirId,
            'daftar_kasir' => $daftarKasir,
            'baris' => $baris,
        ];
    }

    /**
     * RPT-05: Stok dan HPP Bahan.
     *
     * @return array<string, mixed>
     */
    public function stokDanHppBahan(?int $kategoriId = null, bool $hanyaMenipis = false): array
    {
        $query = Bahan::query()->with(['menuItems.kategori'])->orderBy('nama');

        if ($kategoriId !== null) {
            $query->whereHas('menuItems', fn ($q) => $q->where('kategori_id', $kategoriId));
        }

        if ($hanyaMenipis) {
            $query->whereColumn('stok', '<=', 'stok_minimum');
        }

        $baris = $query->get()->map(function (Bahan $bahan): array {
            $stok = (float) $bahan->stok;
            $min = (float) $bahan->stok_minimum;
            $menipis = $stok <= $min;

            return [
                'id' => $bahan->id,
                'nama' => $bahan->nama,
                'satuan' => $bahan->satuan,
                'stok' => $stok,
                'stok_minimum' => $min,
                'status' => $menipis ? 'Menipis' : 'Aman',
                'menipis' => $menipis,
                'harga_satuan' => (int) $bahan->harga_satuan,
                'nilai_stok' => (int) round($stok * (int) $bahan->harga_satuan),
                'menu_terkait' => $bahan->menuItems->pluck('nama')->implode(', '),
            ];
        })->all();

        return [
            'kategori_id' => $kategoriId,
            'hanya_menipis' => $hanyaMenipis,
            'baris' => $baris,
        ];
    }

    /**
     * @return array{pendapatan: int, hpp: int, pengeluaran: int, laba_bersih: int}
     */
    private function hitungPeriodeLabaRugi(CarbonImmutable $mulai, CarbonImmutable $selesai): array
    {
        $pesananList = Pesanan::query()
            ->where('is_uji', false)
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('status_bayar', StatusBayar::Lunas->value)
            ->whereBetween('created_at', [$mulai, $selesai])
            ->with('itemPesanan')
            ->get();

        $pendapatan = (int) $pesananList->sum('total');
        $hpp = $this->hitungHppDariPesanan($pesananList);

        $pengeluaran = (int) TransaksiKeuangan::query()
            ->where('is_uji', false)
            ->whereNull('dibatalkan_pada')
            ->where('jenis', JenisTransaksiKeuangan::Pengeluaran->value)
            ->whereBetween('created_at', [$mulai, $selesai])
            ->sum('jumlah');

        return [
            'pendapatan' => $pendapatan,
            'hpp' => $hpp,
            'pengeluaran' => $pengeluaran,
            'laba_bersih' => $pendapatan - $hpp - $pengeluaran,
        ];
    }

    /**
     * @param  Collection<int, Pesanan>  $pesananList
     */
    private function hitungHppDariPesanan(Collection $pesananList): int
    {
        $items = $pesananList->flatMap(fn (Pesanan $p) => $p->itemPesanan);
        if ($items->isEmpty()) {
            return 0;
        }

        $resepPerMenu = Resep::query()
            ->whereIn('menu_item_id', $items->pluck('menu_item_id')->unique())
            ->with('bahan')
            ->get()
            ->groupBy('menu_item_id');

        $totalHpp = 0.0;

        foreach ($items as $item) {
            $resepMenu = $resepPerMenu->get($item->menu_item_id);
            if ($resepMenu === null) {
                continue;
            }

            foreach ($resepMenu as $resep) {
                if ($resep->bahan !== null) {
                    $totalHpp += ((int) $item->jumlah)
                        * ((float) $resep->jumlah_pakai)
                        * ((int) $resep->bahan->harga_satuan);
                }
            }
        }

        return (int) round($totalHpp);
    }

    /**
     * @return array<int, array{tanggal: string, pendapatan: int, hpp: int, pengeluaran: int, laba_bersih: int}>
     */
    private function rincianHarianLabaRugi(CarbonImmutable $mulai, CarbonImmutable $selesai): array
    {
        $pesananList = Pesanan::query()
            ->where('is_uji', false)
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('status_bayar', StatusBayar::Lunas->value)
            ->whereBetween('created_at', [$mulai, $selesai])
            ->with('itemPesanan')
            ->get()
            ->groupBy(
                fn (Pesanan $p): string => $p->created_at !== null
                    ? $p->created_at->timezone('Asia/Jakarta')->toDateString()
                    : $mulai->toDateString(),
            );

        $pengeluaranList = TransaksiKeuangan::query()
            ->where('is_uji', false)
            ->whereNull('dibatalkan_pada')
            ->where('jenis', JenisTransaksiKeuangan::Pengeluaran->value)
            ->whereBetween('created_at', [$mulai, $selesai])
            ->get()
            ->groupBy(
                fn (TransaksiKeuangan $t): string => $t->created_at !== null
                    ? $t->created_at->timezone('Asia/Jakarta')->toDateString()
                    : $mulai->toDateString(),
            );

        $hasil = [];
        foreach (CarbonPeriod::create($mulai->toDateString(), $selesai->toDateString()) as $hari) {
            $tgl = $hari->format('Y-m-d');
            /** @var Collection<int, Pesanan> $pesananHari */
            $pesananHari = $pesananList->get($tgl, collect());
            /** @var Collection<int, TransaksiKeuangan> $pengeluaranHari */
            $pengeluaranHari = $pengeluaranList->get($tgl, collect());

            $pendapatan = (int) $pesananHari->sum('total');
            $hpp = $this->hitungHppDariPesanan($pesananHari);
            $pengeluaran = (int) $pengeluaranHari->sum('jumlah');

            $hasil[] = [
                'tanggal' => $tgl,
                'pendapatan' => $pendapatan,
                'hpp' => $hpp,
                'pengeluaran' => $pengeluaran,
                'laba_bersih' => $pendapatan - $hpp - $pengeluaran,
            ];
        }

        return $hasil;
    }

    private function hitungSaldoSebelumTanggal(CarbonImmutable $batasMulai, SumberDana $sumberDana): int
    {
        $metode = $sumberDana === SumberDana::LaciKasir ? MetodeBayar::Tunai : MetodeBayar::Transfer;

        $masukPesanan = (int) Pesanan::query()
            ->where('is_uji', false)
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('status_bayar', StatusBayar::Lunas->value)
            ->where('metode_bayar', $metode->value)
            ->where('created_at', '<', $batasMulai)
            ->sum('total');

        $masukModal = (int) TransaksiKeuangan::query()
            ->where('is_uji', false)
            ->whereNull('dibatalkan_pada')
            ->where('sumber_dana', $sumberDana->value)
            ->where('jenis', JenisTransaksiKeuangan::Modal->value)
            ->where('created_at', '<', $batasMulai)
            ->sum('jumlah');

        $keluar = (int) TransaksiKeuangan::query()
            ->where('is_uji', false)
            ->whereNull('dibatalkan_pada')
            ->where('sumber_dana', $sumberDana->value)
            ->whereIn('jenis', [
                JenisTransaksiKeuangan::Pengeluaran->value,
                JenisTransaksiKeuangan::Hpp->value,
                JenisTransaksiKeuangan::Prive->value,
            ])
            ->where('created_at', '<', $batasMulai)
            ->sum('jumlah');

        return $masukPesanan + $masukModal - $keluar;
    }
}
