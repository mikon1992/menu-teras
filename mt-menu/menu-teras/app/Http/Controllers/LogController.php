<?php

namespace App\Http\Controllers;

use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Http\Requests\Log\SimpanAmbangNyangkutRequest;
use App\Http\Requests\Log\VoidPesananNyangkutRequest;
use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Services\LogService;
use App\Services\OrderService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LogController extends Controller
{
    public function index(Request $request): View
    {
        $nomorPesanan = trim((string) $request->query('nomor_pesanan', ''));
        $pelaku = trim((string) $request->query('pelaku', ''));
        $aksi = trim((string) $request->query('aksi', ''));
        $tanggalMulai = trim((string) $request->query('tanggal_mulai', ''));
        $tanggalSelesai = trim((string) $request->query('tanggal_selesai', ''));

        $query = LogAktivitas::query()
            ->with('pengguna')
            ->orderByDesc('waktu')
            ->orderByDesc('id');

        $pesananCocok = collect();
        if ($nomorPesanan !== '') {
            $pesananCocok = Pesanan::query()
                ->whereLike('nomor_pesanan', "%{$nomorPesanan}%", caseSensitive: false)
                ->with(['tiket:id,pesanan_id', 'buktiTransfer:id,pesanan_id'])
                ->get();

            $pesananIds = $pesananCocok->pluck('id')->all();
            $tiketIds = $pesananCocok->flatMap(fn (Pesanan $p) => $p->tiket->pluck('id'))->all();
            $buktiIds = $pesananCocok->flatMap(fn (Pesanan $p) => $p->buktiTransfer->pluck('id'))->all();

            $query->where(function (Builder $q) use ($pesananIds, $tiketIds, $buktiIds): void {
                if ($pesananIds === [] && $tiketIds === [] && $buktiIds === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }

                if ($pesananIds !== []) {
                    $q->orWhere(fn (Builder $sub) => $sub->where('entitas', 'pesanan')->whereIn('entitas_id', $pesananIds));
                }
                if ($tiketIds !== []) {
                    $q->orWhere(fn (Builder $sub) => $sub->where('entitas', 'tiket')->whereIn('entitas_id', $tiketIds));
                }
                if ($buktiIds !== []) {
                    $q->orWhere(fn (Builder $sub) => $sub->where('entitas', 'bukti_transfer')->whereIn('entitas_id', $buktiIds));
                }
            });
        }

        if ($pelaku !== '') {
            $query->whereHas('pengguna', function (Builder $q) use ($pelaku): void {
                $q->whereLike('nama', "%{$pelaku}%", caseSensitive: false)
                    ->orWhereLike('username', "%{$pelaku}%", caseSensitive: false);
            });
        }

        if ($aksi !== '') {
            $query->whereLike('aksi', "%{$aksi}%", caseSensitive: false);
        }

        if ($tanggalMulai !== '') {
            $mulai = CarbonImmutable::parse($tanggalMulai, 'Asia/Jakarta')->startOfDay();
            $query->where('waktu', '>=', $mulai);
        }

        if ($tanggalSelesai !== '') {
            $selesai = CarbonImmutable::parse($tanggalSelesai, 'Asia/Jakarta')->endOfDay();
            $query->where('waktu', '<=', $selesai);
        }

        $logList = $query->limit(100)->get();

        $ambangNyangkut = max(1, (int) (Pengaturan::query()->where('kunci', 'ambang_pesanan_nyangkut')->value('nilai') ?? 15));
        $pesananNyangkut = $this->cariPesananNyangkut($ambangNyangkut);

        $daftarAksi = LogAktivitas::query()
            ->select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        return view('log.index', [
            'logList' => $logList,
            'pesananCocok' => $pesananCocok,
            'pesananNyangkut' => $pesananNyangkut,
            'ambangNyangkut' => $ambangNyangkut,
            'daftarAksi' => $daftarAksi,
            'filter' => [
                'nomor_pesanan' => $nomorPesanan,
                'pelaku' => $pelaku,
                'aksi' => $aksi,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
            ],
        ]);
    }

    public function timeline(Pesanan $pesanan): View
    {
        $pesanan->load(['meja', 'tiket.notifikasiTelegram', 'buktiTransfer', 'itemPesanan']);

        $tiketIds = $pesanan->tiket->pluck('id')->all();
        $buktiIds = $pesanan->buktiTransfer->pluck('id')->all();

        $timeline = LogAktivitas::query()
            ->with('pengguna')
            ->where(function (Builder $q) use ($pesanan, $tiketIds, $buktiIds): void {
                $q->where(fn (Builder $sub) => $sub->where('entitas', 'pesanan')->where('entitas_id', $pesanan->id));

                if ($tiketIds !== []) {
                    $q->orWhere(fn (Builder $sub) => $sub->where('entitas', 'tiket')->whereIn('entitas_id', $tiketIds));
                }

                if ($buktiIds !== []) {
                    $q->orWhere(fn (Builder $sub) => $sub->where('entitas', 'bukti_transfer')->whereIn('entitas_id', $buktiIds));
                }
            })
            ->orderBy('waktu')
            ->orderBy('id')
            ->get();

        return view('log.timeline', [
            'pesanan' => $pesanan,
            'timeline' => $timeline,
        ]);
    }

    public function updateAmbang(SimpanAmbangNyangkutRequest $request): RedirectResponse
    {
        $nilai = $request->integer('ambang_pesanan_nyangkut');

        $pengaturan = Pengaturan::updateOrCreate(
            ['kunci' => 'ambang_pesanan_nyangkut'],
            ['nilai' => (string) $nilai],
        );

        LogService::catat('ubah_ambang_nyangkut', 'pengaturan', $pengaturan->id, [
            'ambang_pesanan_nyangkut' => $nilai,
        ]);

        return redirect()
            ->route('log.index')
            ->with('sukses', "Ambang pesanan nyangkut diubah menjadi {$nilai} menit.");
    }

    public function voidPesanan(
        VoidPesananNyangkutRequest $request,
        Pesanan $pesanan,
        OrderService $orderService,
    ): RedirectResponse {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        $orderService->batal(
            pesanan: $pesanan,
            alasan: $request->string('alasan')->toString(),
            aktor: $aktor,
        );

        return redirect()
            ->route('log.index')
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} berhasil dibatalkan (void).");
    }

    /**
     * @return Collection<int, Pesanan>
     */
    private function cariPesananNyangkut(int $ambangMenit): Collection
    {
        $batas = now()->subMinutes($ambangMenit);

        return Pesanan::query()
            ->whereNotIn('status', [StatusPesanan::Selesai->value, StatusPesanan::Dibatalkan->value])
            ->whereHas('tiket', fn (Builder $q) => $q->where('status', '!=', StatusTiket::Diantar->value))
            ->with(['meja', 'tiket.notifikasiTelegram', 'itemPesanan'])
            ->orderBy('created_at')
            ->get()
            ->filter(function (Pesanan $pesanan) use ($batas): bool {
                return $pesanan->tiket
                    ->where('status', '!=', StatusTiket::Diantar)
                    ->contains(function (Tiket $tiket) use ($batas): bool {
                        $waktuTerakhir = $tiket->waktu_siap
                            ?? $tiket->waktu_diproses
                            ?? $tiket->waktu_diterima
                            ?? $tiket->waktu_baru
                            ?? $tiket->updated_at
                            ?? $tiket->created_at;

                        return $waktuTerakhir !== null && $waktuTerakhir->lessThan($batas);
                    });
            })
            ->values();
    }
}
