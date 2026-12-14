<?php

namespace App\Http\Controllers;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\SumberDana;
use App\Http\Requests\Kas\BukaKasRequest;
use App\Http\Requests\Kas\TutupKasRequest;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\SesiKas;
use App\Models\TransaksiKeuangan;
use App\Services\CashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KasController extends Controller
{
    public function __construct(
        private readonly CashService $cashService,
    ) {}

    public function index(): View
    {
        $sesiTerbuka = $this->cashService->sesiTerbuka();

        $saldoSeharusnya = null;
        $rincian = null;
        $pesananTanpaBukti = collect();

        if ($sesiTerbuka !== null) {
            $sesiTerbuka->load('kasir');
            $saldoSeharusnya = $this->cashService->saldoSeharusnya($sesiTerbuka);
            $pesananTanpaBukti = $this->cashService->pesananTransferTanpaBukti($sesiTerbuka);

            $pembayaranTunai = (int) Pesanan::query()
                ->whereBetween('dibayar_pada', [$sesiTerbuka->waktu_buka, now()])
                ->where('status', '!=', StatusPesanan::Dibatalkan->value)
                ->where('status_bayar', StatusBayar::Lunas->value)
                ->where('metode_bayar', MetodeBayar::Tunai->value)
                ->sum('total');

            $setoranModal = (int) TransaksiKeuangan::query()
                ->where('sesi_kas_id', $sesiTerbuka->id)
                ->whereNull('dibatalkan_pada')
                ->where('sumber_dana', SumberDana::LaciKasir->value)
                ->where('jenis', JenisTransaksiKeuangan::Modal->value)
                ->sum('jumlah');

            $pengeluaranLaci = (int) TransaksiKeuangan::query()
                ->where('sesi_kas_id', $sesiTerbuka->id)
                ->whereNull('dibatalkan_pada')
                ->where('sumber_dana', SumberDana::LaciKasir->value)
                ->whereIn('jenis', [
                    JenisTransaksiKeuangan::Pengeluaran->value,
                    JenisTransaksiKeuangan::Hpp->value,
                    JenisTransaksiKeuangan::Prive->value,
                ])
                ->sum('jumlah');

            $rincian = [
                'pembayaran_tunai' => $pembayaranTunai,
                'setoran_modal' => $setoranModal,
                'pengeluaran_laci' => $pengeluaranLaci,
            ];
        }

        $riwayatSesi = SesiKas::query()
            ->with('kasir')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('kas.index', [
            'sesiTerbuka' => $sesiTerbuka,
            'saldoSeharusnya' => $saldoSeharusnya,
            'rincian' => $rincian,
            'pesananTanpaBukti' => $pesananTanpaBukti,
            'riwayatSesi' => $riwayatSesi,
        ]);
    }

    public function buka(BukaKasRequest $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        $sesi = $this->cashService->buka($request->integer('modal_awal'), $pengguna);

        return redirect()
            ->route('kas.index')
            ->with('sukses', "Sesi kas #{$sesi->id} dibuka dengan modal Rp ".number_format($sesi->modal_awal, 0, ',', '.').'.');
    }

    public function tutup(TutupKasRequest $request, SesiKas $sesiKas): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        $ditutup = $this->cashService->tutup($sesiKas, $request->integer('uang_fisik'), $pengguna);

        return redirect()
            ->route('kas.index')
            ->with('sukses', "Sesi kas #{$ditutup->id} berhasil ditutup (selisih Rp ".number_format((int) $ditutup->selisih, 0, ',', '.').').');
    }
}
