<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\Stasiun;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Http\Requests\Tiket\UbahStatusTiketRequest;
use App\Models\ItemPesanan;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Tiket;
use App\Models\Ulasan;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DapurController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $stasiun = $this->tentukanStasiun($request, $pengguna);

        return view('dapur.index', [
            'dataAwal' => $this->susunDataLayar($stasiun, $pengguna),
            'isOwner' => $pengguna->role === Role::Owner,
        ]);
    }

    public function tiketJson(Request $request): JsonResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $stasiun = $this->tentukanStasiun($request, $pengguna);

        return response()->json($this->susunDataLayar($stasiun, $pengguna));
    }

    public function ubahStatus(UbahStatusTiketRequest $request, Tiket $tiket): JsonResponse|RedirectResponse
    {
        /** @var StatusTiket $statusBaru */
        $statusBaru = $request->enum('status', StatusTiket::class);

        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        $diperbarui = $this->ticketService->ubahStatus($tiket, $statusBaru, $pengguna);

        if ($request->expectsJson()) {
            return response()->json([
                'sukses' => true,
                'tiket_id' => $diperbarui->id,
                'status' => $diperbarui->status->value,
            ]);
        }

        return redirect()
            ->route('dapur.index', $pengguna->role === Role::Owner ? ['stasiun' => $diperbarui->stasiun->value] : [])
            ->with('sukses', "Status tiket #{$diperbarui->id} diubah menjadi {$diperbarui->status->value}.");
    }

    private function tentukanStasiun(Request $request, Pengguna $pengguna): Stasiun
    {
        return match ($pengguna->role) {
            Role::Barista => Stasiun::Barista,
            Role::Kitchen => Stasiun::Kitchen,
            default => Stasiun::tryFrom((string) $request->query('stasiun', 'barista')) ?? Stasiun::Barista,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function susunDataLayar(Stasiun $stasiun, Pengguna $pengguna): array
    {
        $ambangKuning = max(1, (int) (Pengaturan::query()->where('kunci', 'ambang_timer_kuning')->value('nilai') ?? 5));
        $ambangMerah = max($ambangKuning + 1, (int) (Pengaturan::query()->where('kunci', 'ambang_timer_merah')->value('nilai') ?? 10));

        $sekarang = now();

        $tiketList = Tiket::query()
            ->where('stasiun', $stasiun->value)
            ->whereIn('status', [
                StatusTiket::Baru->value,
                StatusTiket::Diterima->value,
                StatusTiket::Diproses->value,
            ])
            ->whereHas('pesanan', fn ($query) => $query->where('status', '!=', StatusPesanan::Dibatalkan->value))
            ->with(['pesanan.meja', 'itemPesanan'])
            ->orderBy('waktu_baru')
            ->orderBy('id')
            ->get()
            ->map(function (Tiket $tiket) use ($ambangKuning, $ambangMerah, $sekarang, $pengguna): array {
                $waktuBaru = $tiket->waktu_baru ?? $tiket->created_at ?? $sekarang;
                $detikTunggu = (int) $waktuBaru->diffInSeconds($sekarang);
                $menitTunggu = (int) floor($detikTunggu / 60);

                $warnaTimer = 'normal';
                if ($tiket->status === StatusTiket::Baru) {
                    if ($menitTunggu >= $ambangMerah) {
                        $warnaTimer = 'merah';
                    } elseif ($menitTunggu >= $ambangKuning) {
                        $warnaTimer = 'kuning';
                    }
                }

                $statusBerikutnya = $this->ticketService->statusBerikutnyaStasiun($tiket->status);
                $labelAksi = match ($statusBerikutnya) {
                    StatusTiket::Diterima => 'Terima',
                    StatusTiket::Diproses => 'Proses',
                    StatusTiket::Siap => 'Siap',
                    default => null,
                };

                return [
                    'id' => $tiket->id,
                    'nomor_pesanan' => $tiket->pesanan->nomor_pesanan,
                    'meja' => $tiket->pesanan->meja?->nomor ?? '-',
                    'nama_pemesan' => $tiket->pesanan->nama_pemesan,
                    'stasiun' => $tiket->stasiun->value,
                    'status' => $tiket->status->value,
                    'status_berikutnya' => $statusBerikutnya?->value,
                    'label_aksi' => $labelAksi,
                    'waktu_baru_iso' => $waktuBaru->toIso8601String(),
                    'detik_tunggu' => $detikTunggu,
                    'menit_tunggu' => $menitTunggu,
                    'warna_timer' => $warnaTimer,
                    'boleh_ubah' => $pengguna->can('ubahStatus', $tiket),
                    'aksi_url' => route('dapur.tiket.status', $tiket),
                    'items' => $tiket->itemPesanan->map(fn (ItemPesanan $item): array => [
                        'nama_item' => $item->nama_item,
                        'nama_varian' => $item->nama_varian,
                        'jumlah' => $item->jumlah,
                        'catatan' => $item->catatan,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        $masukanQuery = Ulasan::query()
            ->with(['itemPesanan.pesanan.meja', 'itemPesanan.menuItem'])
            ->orderByDesc('id');

        if ($pengguna->role !== Role::Owner) {
            $masukanQuery->whereHas(
                'itemPesanan.menuItem',
                fn ($q) => $q->where('stasiun', $stasiun->value),
            );
        }

        $masukanList = $masukanQuery
            ->limit(30)
            ->get()
            ->map(fn (Ulasan $ulasan): array => [
                'id' => $ulasan->id,
                'nomor_pesanan' => $ulasan->itemPesanan->pesanan->nomor_pesanan,
                'meja' => $ulasan->itemPesanan->pesanan->meja?->nomor ?? '-',
                'nama_item' => $ulasan->itemPesanan->nama_item,
                'nama_varian' => $ulasan->itemPesanan->nama_varian,
                'stasiun' => $ulasan->itemPesanan->menuItem->stasiun->value,
                'rating' => $ulasan->rating,
                'komentar' => $ulasan->komentar,
                'waktu' => $ulasan->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '',
            ])
            ->values()
            ->all();

        return [
            'stasiun' => $stasiun->value,
            'label_stasiun' => $stasiun === Stasiun::Barista ? 'Barista (Lt. 2)' : 'Kitchen (Lt. 1)',
            'ambang_kuning' => $ambangKuning,
            'ambang_merah' => $ambangMerah,
            'server_now' => $sekarang->toIso8601String(),
            'tiket' => $tiketList,
            'masukan' => $masukanList,
        ];
    }
}
