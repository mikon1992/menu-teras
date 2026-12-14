<?php

namespace App\Http\Controllers;

use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Http\Requests\Pesanan\SimpanPesananPublikRequest;
use App\Http\Requests\Pesanan\UbahPesananPublikRequest;
use App\Models\MenuItem;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananPublikController extends Controller
{
    public const MAKSIMAL_MENUNGGU_BAYAR_PER_MEJA = 3;

    public function store(SimpanPesananPublikRequest $request, OrderService $orderService): RedirectResponse
    {
        /** @var array<int, int> $riwayat */
        $riwayat = $request->session()->get('pesanan_qr_ids', []);

        /** @var array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}> $items */
        $items = $request->validated('items');

        $pesanan = DB::transaction(function () use ($request, $orderService, $items, $riwayat): Pesanan {
            $meja = $request->meja();
            $mejaTerkunci = $meja->newQuery()->whereKey($meja->id)->lockForUpdate()->firstOrFail();

            if ($riwayat !== []) {
                $jumlahMenungguBayar = Pesanan::query()
                    ->whereIn('id', $riwayat)
                    ->where('meja_id', $mejaTerkunci->id)
                    ->where('status', StatusPesanan::MenungguBayar->value)
                    ->count();

                if ($jumlahMenungguBayar >= self::MAKSIMAL_MENUNGGU_BAYAR_PER_MEJA) {
                    throw ValidationException::withMessages([
                        'items' => 'Maksimal 3 pesanan menunggu bayar untuk meja ini dalam satu sesi. Silakan bayar atau batalkan pesanan sebelumnya terlebih dahulu.',
                    ]);
                }
            }

            return $orderService->buat(
                meja: $mejaTerkunci,
                namaPemesan: $request->string('nama_pemesan')->toString(),
                items: $items,
                sumber: SumberPesanan::Qr,
            );
        });

        $riwayat[] = $pesanan->id;
        $request->session()->put('pesanan_qr_ids', array_values(array_unique($riwayat)));

        return redirect()
            ->route('publik.pesanan.show', $pesanan->token_publik)
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} berhasil dikirim.");
    }

    public function show(string $tokenPublik): View
    {
        $pesanan = Pesanan::query()
            ->where('token_publik', $tokenPublik)
            ->with(['meja', 'itemPesanan', 'tiket'])
            ->firstOrFail();

        $bolehUbahAtauBatal = Gate::forUser(null)->allows('ubah', $pesanan);

        $menuAktif = $bolehUbahAtauBatal
            ? MenuItem::query()
                ->where('aktif', true)
                ->where('sold_out', false)
                ->with('varian')
                ->orderBy('nama')
                ->get()
            : collect();

        return view('publik.pesanan', [
            'pesanan' => $pesanan,
            'bolehUbahAtauBatal' => $bolehUbahAtauBatal,
            'urlScan' => route('pos.scan.token', $pesanan->token_publik),
            'menuAktif' => $menuAktif,
            'statusData' => $this->susunStatus($pesanan),
        ]);
    }

    public function status(string $tokenPublik): JsonResponse
    {
        $pesanan = Pesanan::query()
            ->where('token_publik', $tokenPublik)
            ->with('tiket')
            ->firstOrFail();

        return response()->json($this->susunStatus($pesanan));
    }

    public function update(UbahPesananPublikRequest $request, string $tokenPublik, OrderService $orderService): RedirectResponse
    {
        $pesanan = Pesanan::query()
            ->where('token_publik', $tokenPublik)
            ->firstOrFail();

        /** @var array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}> $items */
        $items = $request->validated('items');

        $orderService->ubah(
            pesanan: $pesanan,
            namaPemesan: $request->string('nama_pemesan')->toString(),
            items: $items,
        );

        return redirect()
            ->route('publik.pesanan.show', $pesanan->token_publik)
            ->with('sukses', 'Pesanan berhasil diperbarui.');
    }

    public function batal(string $tokenPublik, OrderService $orderService): RedirectResponse
    {
        $pesanan = Pesanan::query()
            ->where('token_publik', $tokenPublik)
            ->firstOrFail();

        Gate::forUser(null)->authorize('batal', $pesanan);

        $orderService->batal($pesanan, 'Dibatalkan oleh pelanggan');

        return redirect()
            ->route('publik.pesanan.show', $pesanan->token_publik)
            ->with('sukses', 'Pesanan berhasil dibatalkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function susunStatus(Pesanan $pesanan): array
    {
        $statusTampil = match ($pesanan->status) {
            StatusPesanan::MenungguBayar => 'Menunggu pembayaran',
            StatusPesanan::Selesai => 'Selesai',
            StatusPesanan::Dibatalkan => 'Dibatalkan',
            StatusPesanan::Dikonfirmasi => $this->labelStatusDikonfirmasi($pesanan),
        };

        $tiketData = $pesanan->tiket->map(fn (Tiket $tiket): array => [
            'stasiun' => $tiket->stasiun->value,
            'status' => $tiket->status->value,
            'label' => match ($tiket->status) {
                StatusTiket::Baru, StatusTiket::Diterima, StatusTiket::Diproses => 'Sedang dibuat',
                StatusTiket::Siap => 'Siap',
                StatusTiket::Diantar => 'Diantar',
            },
        ])->values()->all();

        return [
            'nomor_pesanan' => $pesanan->nomor_pesanan,
            'status' => $pesanan->status->value,
            'status_bayar' => $pesanan->status_bayar->value,
            'status_tampil' => $statusTampil,
            'versi' => $pesanan->versi,
            'total' => $pesanan->total,
            'alasan_batal' => $pesanan->alasan_batal,
            'tiket' => $tiketData,
        ];
    }

    private function labelStatusDikonfirmasi(Pesanan $pesanan): string
    {
        $tikets = $pesanan->tiket;

        if ($tikets->isEmpty()) {
            return 'Sedang dibuat';
        }

        if ($tikets->every(fn (Tiket $tiket): bool => $tiket->status === StatusTiket::Diantar)) {
            return 'Diantar';
        }

        if ($tikets->every(fn (Tiket $tiket): bool => in_array($tiket->status, [StatusTiket::Siap, StatusTiket::Diantar], true))) {
            return 'Siap';
        }

        return 'Sedang dibuat';
    }
}
