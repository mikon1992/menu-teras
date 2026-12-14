<?php

namespace App\Http\Controllers;

use App\Exports\LaporanArrayExport;
use App\Models\KategoriMenu;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'laba_rugi');
        [$mulai, $selesai] = $this->rentangTanggal($request);

        $kategoriList = KategoriMenu::query()->orderBy('urutan')->orderBy('nama')->get();

        $kategoriId = $request->filled('kategori_id') ? $request->integer('kategori_id') : null;
        $kasirId = $request->filled('kasir_id') ? $request->integer('kasir_id') : null;
        $sumberDana = $request->filled('sumber_dana') ? (string) $request->query('sumber_dana') : null;
        $jenis = $request->filled('jenis') ? (string) $request->query('jenis') : null;
        $hanyaMenipis = $request->boolean('hanya_menipis');

        $labaRugi = $this->reportService->labaRugi($mulai, $selesai);
        $arusKas = $this->reportService->arusKas($mulai, $selesai, $sumberDana, $jenis);
        $analitik = $this->reportService->analitikPenjualan($mulai, $selesai, $kategoriId);
        $selisihKas = $this->reportService->riwayatSelisihKas($mulai, $selesai, $kasirId);
        $stokHpp = $this->reportService->stokDanHppBahan($kategoriId, $hanyaMenipis);

        return view('laporan.index', [
            'tab' => $tab,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'kategoriList' => $kategoriList,
            'labaRugi' => $labaRugi,
            'arusKas' => $arusKas,
            'analitik' => $analitik,
            'selisihKas' => $selisihKas,
            'stokHpp' => $stokHpp,
        ]);
    }

    public function labaRugiPdf(Request $request): Response
    {
        [$mulai, $selesai] = $this->rentangTanggal($request);
        $data = $this->reportService->labaRugi($mulai, $selesai);

        return Pdf::loadView('laporan.pdf.laba_rugi', ['data' => $data])
            ->download("laporan-laba-rugi-{$mulai}-{$selesai}.pdf");
    }

    public function labaRugiExcel(Request $request): BinaryFileResponse
    {
        [$mulai, $selesai] = $this->rentangTanggal($request);
        $data = $this->reportService->labaRugi($mulai, $selesai);

        $rows = array_map(
            fn (array $b): array => [
                $b['tanggal'],
                $b['pendapatan'],
                $b['hpp'],
                $b['pengeluaran'],
                $b['laba_bersih'],
            ],
            $data['harian'],
        );

        return Excel::download(
            new LaporanArrayExport(['Tanggal', 'Pendapatan', 'HPP', 'Pengeluaran', 'Laba Bersih'], $rows),
            "laporan-laba-rugi-{$mulai}-{$selesai}.xlsx",
        );
    }

    public function arusKasPdf(Request $request): Response
    {
        [$mulai, $selesai] = $this->rentangTanggal($request);
        $data = $this->reportService->arusKas(
            $mulai,
            $selesai,
            $request->filled('sumber_dana') ? (string) $request->query('sumber_dana') : null,
            $request->filled('jenis') ? (string) $request->query('jenis') : null,
        );

        return Pdf::loadView('laporan.pdf.arus_kas', ['data' => $data])
            ->setPaper('a4', 'landscape')
            ->download("laporan-arus-kas-{$mulai}-{$selesai}.pdf");
    }

    public function arusKasExcel(Request $request): BinaryFileResponse
    {
        [$mulai, $selesai] = $this->rentangTanggal($request);
        $data = $this->reportService->arusKas(
            $mulai,
            $selesai,
            $request->filled('sumber_dana') ? (string) $request->query('sumber_dana') : null,
            $request->filled('jenis') ? (string) $request->query('jenis') : null,
        );

        $rows = array_map(
            fn (array $b): array => [
                $b['tanggal'],
                $b['laci_awal'],
                $b['laci_masuk'],
                $b['laci_keluar'],
                $b['laci_akhir'],
                $b['bank_awal'],
                $b['bank_masuk'],
                $b['bank_keluar'],
                $b['bank_akhir'],
            ],
            $data['baris'],
        );

        return Excel::download(
            new LaporanArrayExport([
                'Tanggal', 'Laci Awal', 'Laci Masuk', 'Laci Keluar', 'Laci Akhir',
                'Bank Awal', 'Bank Masuk', 'Bank Keluar', 'Bank Akhir',
            ], $rows),
            "laporan-arus-kas-{$mulai}-{$selesai}.xlsx",
        );
    }

    public function analitikPdf(Request $request): Response
    {
        [$mulai, $selesai] = $this->rentangTanggal($request);
        $kategoriId = $request->filled('kategori_id') ? $request->integer('kategori_id') : null;
        $data = $this->reportService->analitikPenjualan($mulai, $selesai, $kategoriId);

        return Pdf::loadView('laporan.pdf.analitik_penjualan', ['data' => $data])
            ->download("laporan-analitik-penjualan-{$mulai}-{$selesai}.pdf");
    }

    public function analitikExcel(Request $request): BinaryFileResponse
    {
        [$mulai, $selesai] = $this->rentangTanggal($request);
        $kategoriId = $request->filled('kategori_id') ? $request->integer('kategori_id') : null;
        $data = $this->reportService->analitikPenjualan($mulai, $selesai, $kategoriId);

        $rows = array_map(
            fn (array $m): array => [
                $m['nama_item'],
                $m['jumlah'],
                $m['omzet'],
            ],
            $data['menu_terlaris'],
        );

        return Excel::download(
            new LaporanArrayExport(['Menu', 'Jumlah Terjual', 'Omzet'], $rows),
            "laporan-analitik-penjualan-{$mulai}-{$selesai}.xlsx",
        );
    }

    public function selisihKasExcel(Request $request): BinaryFileResponse
    {
        [$mulai, $selesai] = $this->rentangTanggal($request);
        $kasirId = $request->filled('kasir_id') ? $request->integer('kasir_id') : null;
        $data = $this->reportService->riwayatSelisihKas($mulai, $selesai, $kasirId);

        $rows = array_map(
            fn (array $b): array => [
                $b['id'],
                $b['kasir'],
                $b['waktu_buka'],
                $b['waktu_tutup'],
                $b['modal_awal'],
                $b['saldo_seharusnya'],
                $b['uang_fisik'],
                $b['selisih'],
                $b['status_selisih'],
            ],
            $data['baris'],
        );

        return Excel::download(
            new LaporanArrayExport([
                'ID Sesi', 'Kasir', 'Waktu Buka', 'Waktu Tutup', 'Modal Awal',
                'Saldo Seharusnya', 'Uang Fisik', 'Selisih', 'Status Selisih',
            ], $rows),
            "laporan-selisih-kas-{$mulai}-{$selesai}.xlsx",
        );
    }

    public function stokHppExcel(Request $request): BinaryFileResponse
    {
        $kategoriId = $request->filled('kategori_id') ? $request->integer('kategori_id') : null;
        $hanyaMenipis = $request->boolean('hanya_menipis');
        $data = $this->reportService->stokDanHppBahan($kategoriId, $hanyaMenipis);

        $rows = array_map(
            fn (array $b): array => [
                $b['nama'],
                $b['satuan'],
                $b['stok'],
                $b['stok_minimum'],
                $b['status'],
                $b['harga_satuan'],
                $b['nilai_stok'],
                $b['menu_terkait'],
            ],
            $data['baris'],
        );

        return Excel::download(
            new LaporanArrayExport([
                'Nama Bahan', 'Satuan', 'Stok', 'Stok Minimum', 'Status',
                'Harga Satuan', 'Nilai Stok', 'Menu Terkait',
            ], $rows),
            'laporan-stok-hpp-bahan.xlsx',
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function rentangTanggal(Request $request): array
    {
        $defaultMulai = now()->timezone('Asia/Jakarta')->startOfMonth()->toDateString();
        $defaultSelesai = now()->timezone('Asia/Jakarta')->toDateString();

        $mulai = trim((string) $request->query('tanggal_mulai', $defaultMulai));
        $selesai = trim((string) $request->query('tanggal_selesai', $defaultSelesai));

        return [$mulai !== '' ? $mulai : $defaultMulai, $selesai !== '' ? $selesai : $defaultSelesai];
    }
}
