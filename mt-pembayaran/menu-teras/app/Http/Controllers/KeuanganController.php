<?php

namespace App\Http\Controllers;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\SumberDana;
use App\Http\Requests\Keuangan\SimpanKeuanganRequest;
use App\Http\Requests\Keuangan\VoidKeuanganRequest;
use App\Models\Pengguna;
use App\Models\TransaksiKeuangan;
use App\Services\CashService;
use App\Services\KeuanganService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeuanganController extends Controller
{
    public function __construct(
        private readonly KeuanganService $keuanganService,
        private readonly CashService $cashService,
    ) {}

    public function index(Request $request): View
    {
        $tanggalMulai = trim((string) $request->query('tanggal_mulai', ''));
        $tanggalSelesai = trim((string) $request->query('tanggal_selesai', ''));
        $jenisFilter = trim((string) $request->query('jenis', ''));
        $sumberFilter = trim((string) $request->query('sumber_dana', ''));

        $query = TransaksiKeuangan::query()
            ->with(['dicatatOleh', 'sesiKas'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($tanggalMulai !== '') {
            $query->where('created_at', '>=', CarbonImmutable::parse($tanggalMulai, 'Asia/Jakarta')->startOfDay());
        }

        if ($tanggalSelesai !== '') {
            $query->where('created_at', '<=', CarbonImmutable::parse($tanggalSelesai, 'Asia/Jakarta')->endOfDay());
        }

        if ($jenisFilter !== '' && JenisTransaksiKeuangan::tryFrom($jenisFilter) !== null) {
            $query->where('jenis', $jenisFilter);
        }

        if ($sumberFilter !== '' && SumberDana::tryFrom($sumberFilter) !== null) {
            $query->where('sumber_dana', $sumberFilter);
        }

        $transaksiList = $query->get();

        // Transaksi void (dibatalkan_pada != null) tidak dihitung dalam ringkasan
        $aktifList = $transaksiList->filter(fn (TransaksiKeuangan $t): bool => $t->dibatalkan_pada === null);

        $ringkasan = [
            'modal' => (int) $aktifList->where('jenis', JenisTransaksiKeuangan::Modal)->sum('jumlah'),
            'pengeluaran' => (int) $aktifList->where('jenis', JenisTransaksiKeuangan::Pengeluaran)->sum('jumlah'),
            'hpp' => (int) $aktifList->where('jenis', JenisTransaksiKeuangan::Hpp)->sum('jumlah'),
            'prive' => (int) $aktifList->where('jenis', JenisTransaksiKeuangan::Prive)->sum('jumlah'),
        ];

        $sesiTerbuka = $this->cashService->sesiTerbuka();
        $saldoLaci = $sesiTerbuka !== null ? $this->cashService->saldoSeharusnya($sesiTerbuka) : null;

        return view('keuangan.index', [
            'transaksiList' => $transaksiList,
            'ringkasan' => $ringkasan,
            'sesiTerbuka' => $sesiTerbuka,
            'saldoLaci' => $saldoLaci,
            'jenisList' => JenisTransaksiKeuangan::cases(),
            'sumberDanaList' => SumberDana::cases(),
            'filter' => [
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'jenis' => $jenisFilter,
                'sumber_dana' => $sumberFilter,
            ],
        ]);
    }

    public function store(SimpanKeuanganRequest $request): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        /** @var JenisTransaksiKeuangan $jenis */
        $jenis = $request->enum('jenis', JenisTransaksiKeuangan::class);

        /** @var SumberDana $sumberDana */
        $sumberDana = $request->enum('sumber_dana', SumberDana::class);

        $this->keuanganService->catat(
            jenis: $jenis,
            sumberDana: $sumberDana,
            jumlah: $request->integer('jumlah'),
            keterangan: $request->string('keterangan')->toString(),
            aktor: $aktor,
        );

        return redirect()
            ->route('keuangan.index')
            ->with('sukses', 'Transaksi keuangan berhasil dicatat.');
    }

    public function void(VoidKeuanganRequest $request, TransaksiKeuangan $transaksiKeuangan): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        $this->keuanganService->void(
            transaksi: $transaksiKeuangan,
            alasanVoid: $request->string('alasan_void')->toString(),
            aktor: $aktor,
        );

        return redirect()
            ->route('keuangan.index')
            ->with('sukses', "Transaksi #{$transaksiKeuangan->id} berhasil di-void.");
    }
}
