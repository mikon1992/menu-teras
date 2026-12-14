<?php

namespace App\Http\Controllers;

use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Models\ItemPesanan;
use App\Models\Pengguna;
use App\Models\Tiket;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AntarController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        return view('antar.index', [
            'dataAwal' => $this->susunDataAntrean($pengguna),
        ]);
    }

    public function tiketJson(Request $request): JsonResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        return response()->json($this->susunDataAntrean($pengguna));
    }

    public function tandaiDiantar(Request $request, Tiket $tiket): JsonResponse|RedirectResponse
    {
        Gate::authorize('tandaiDiantar', $tiket);

        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        $diperbarui = $this->ticketService->tandaiDiantar($tiket, $pengguna);

        if ($request->expectsJson()) {
            return response()->json([
                'sukses' => true,
                'tiket_id' => $diperbarui->id,
                'status' => $diperbarui->status->value,
            ]);
        }

        return redirect()
            ->route('antar.index')
            ->with('sukses', "Tiket #{$diperbarui->id} ditandai sudah diantar.");
    }

    /**
     * @return array<string, mixed>
     */
    private function susunDataAntrean(Pengguna $pengguna): array
    {
        $tiketList = Tiket::query()
            ->where('status', StatusTiket::Siap->value)
            ->whereHas('pesanan', fn ($query) => $query->where('status', '!=', StatusPesanan::Dibatalkan->value))
            ->with(['pesanan.meja', 'itemPesanan'])
            ->orderBy('waktu_siap')
            ->orderBy('id')
            ->get()
            ->map(fn (Tiket $tiket): array => [
                'id' => $tiket->id,
                'nomor_pesanan' => $tiket->pesanan->nomor_pesanan,
                'meja' => $tiket->pesanan->meja?->nomor ?? '-',
                'nama_pemesan' => $tiket->pesanan->nama_pemesan,
                'stasiun' => $tiket->stasiun->value,
                'waktu_siap' => $tiket->waktu_siap?->format('H:i:s'),
                'boleh_antar' => $pengguna->can('tandaiDiantar', $tiket),
                'antar_url' => route('antar.tiket.diantar', $tiket),
                'items' => $tiket->itemPesanan->map(fn (ItemPesanan $item): array => [
                    'nama_item' => $item->nama_item,
                    'nama_varian' => $item->nama_varian,
                    'jumlah' => $item->jumlah,
                    'catatan' => $item->catatan,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'tiket' => $tiketList,
        ];
    }
}
