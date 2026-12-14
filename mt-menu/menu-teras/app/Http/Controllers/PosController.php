<?php

namespace App\Http\Controllers;

use App\Enums\MetodeBayar;
use App\Enums\SumberPesanan;
use App\Http\Requests\Pos\BatalPesananKasirRequest;
use App\Http\Requests\Pos\CatatPembayaranRequest;
use App\Http\Requests\Pos\SimpanPesananKasirRequest;
use App\Http\Requests\Pos\UbahPesananKasirRequest;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Services\LogService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        $mejaList = Meja::query()->orderByRaw('LENGTH(nomor), nomor')->get();
        $menuList = MenuItem::query()
            ->where('aktif', true)
            ->with(['kategori', 'varian'])
            ->orderBy('kategori_id')
            ->orderBy('nama')
            ->get();

        $awalHari = now()->startOfDay();
        $akhirHari = now()->endOfDay();

        $pesananHarian = Pesanan::query()
            ->whereBetween('created_at', [$awalHari, $akhirHari])
            ->with(['meja', 'itemPesanan', 'tiket'])
            ->orderByDesc('id')
            ->get();

        return view('pos.index', [
            'mejaList' => $mejaList,
            'menuList' => $menuList,
            'pesananHarian' => $pesananHarian,
            'metodeBayarList' => MetodeBayar::cases(),
        ]);
    }

    public function store(SimpanPesananKasirRequest $request, OrderService $orderService): RedirectResponse
    {
        $meja = Meja::query()->findOrFail($request->integer('meja_id'));

        /** @var Pengguna $aktor */
        $aktor = $request->user();

        /** @var array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}> $items */
        $items = $request->validated('items');

        $pesanan = $orderService->buat(
            meja: $meja,
            namaPemesan: $request->string('nama_pemesan')->toString(),
            items: $items,
            sumber: SumberPesanan::Kasir,
            aktor: $aktor,
        );

        $metodeBayar = $request->enum('metode_bayar', MetodeBayar::class);
        if ($metodeBayar !== null) {
            $orderService->catatPembayaran($pesanan, $metodeBayar, $aktor);
        }

        return redirect()
            ->route('pos.index')
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} berhasil dibuat.");
    }

    public function konfirmasi(Request $request, Pesanan $pesanan, OrderService $orderService): RedirectResponse
    {
        Gate::authorize('konfirmasi', $pesanan);

        /** @var Pengguna $aktor */
        $aktor = $request->user();

        $orderService->konfirmasi($pesanan, $aktor);

        return redirect()
            ->route('pos.index')
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} dikonfirmasi dan dikirim ke stasiun.");
    }

    public function edit(Pesanan $pesanan): View
    {
        Gate::authorize('ubah', $pesanan);

        $pesanan->load(['meja', 'itemPesanan']);
        $menuList = MenuItem::query()->where('aktif', true)->with('varian')->orderBy('nama')->get();

        return view('pos.ubah', [
            'pesanan' => $pesanan,
            'menuList' => $menuList,
        ]);
    }

    public function update(UbahPesananKasirRequest $request, Pesanan $pesanan, OrderService $orderService): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        /** @var array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}> $items */
        $items = $request->validated('items');

        $orderService->ubah(
            pesanan: $pesanan,
            namaPemesan: $request->string('nama_pemesan')->toString(),
            items: $items,
            alasan: $request->string('alasan')->toString(),
            aktor: $aktor,
        );

        return redirect()
            ->route('pos.index')
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} berhasil diubah.");
    }

    public function batal(BatalPesananKasirRequest $request, Pesanan $pesanan, OrderService $orderService): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        $orderService->batal(
            pesanan: $pesanan,
            alasan: $request->string('alasan')->toString(),
            aktor: $aktor,
        );

        return redirect()
            ->route('pos.index')
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} dibatalkan.");
    }

    public function bayar(CatatPembayaranRequest $request, Pesanan $pesanan, OrderService $orderService): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        /** @var MetodeBayar $metode */
        $metode = $request->enum('metode_bayar', MetodeBayar::class);

        $orderService->catatPembayaran($pesanan, $metode, $aktor);

        return redirect()
            ->route('pos.index')
            ->with('sukses', "Pembayaran pesanan {$pesanan->nomor_pesanan} dicatat lunas ({$metode->value}).");
    }

    public function toggleSoldOut(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update([
            'sold_out' => ! $menuItem->sold_out,
        ]);

        LogService::catat('ubah_sold_out', 'menu_item', $menuItem->id, [
            'nama' => $menuItem->nama,
            'sold_out' => $menuItem->sold_out,
        ]);

        $status = $menuItem->sold_out ? 'Habis (Sold Out)' : 'Tersedia';

        return redirect()
            ->route('pos.index')
            ->with('sukses', "Status {$menuItem->nama} diubah menjadi {$status}.");
    }
}
