<?php

namespace App\Http\Controllers;

use App\Enums\MetodeBayar;
use App\Enums\StatusPesanan;
use App\Enums\SumberPesanan;
use App\Http\Requests\Pos\BatalPesananKasirRequest;
use App\Http\Requests\Pos\CatatPembayaranRequest;
use App\Http\Requests\Pos\SimpanPesananKasirRequest;
use App\Http\Requests\Pos\UbahPesananKasirRequest;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Services\CashierService;
use App\Services\LogService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $metodeBayar = $request->enum('metode_bayar', MetodeBayar::class);
        $pesanan = DB::transaction(function () use ($meja, $request, $items, $aktor, $metodeBayar, $orderService): Pesanan {
            $pesanan = $orderService->buat(
                meja: $meja,
                namaPemesan: $request->string('nama_pemesan')->toString(),
                items: $items,
                sumber: SumberPesanan::Kasir,
                aktor: $aktor,
            );

            if ($metodeBayar !== null) {
                $uangDiterima = $request->filled('uang_diterima')
                    ? $request->integer('uang_diterima')
                    : ($metodeBayar === MetodeBayar::Tunai ? $pesanan->total : null);

                $pesanan = app(CashierService::class)->terimaPembayaran(
                    $pesanan,
                    $metodeBayar,
                    $uangDiterima,
                    $pesanan->versi,
                    $aktor,
                );
            }

            return $pesanan;
        });

        return redirect()
            ->route('pos.index')
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} berhasil dibuat.");
    }

    public function scan(): View
    {
        return view('pos.scan');
    }

    public function cariDenganKode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_pendek' => ['required', 'string', 'size:6', 'regex:/^[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{6}$/i'],
        ], [
            'kode_pendek.required' => 'Kode pesanan wajib diisi.',
            'kode_pendek.size' => 'Kode pesanan terdiri dari 6 karakter.',
            'kode_pendek.regex' => 'Kode pesanan tidak valid.',
        ]);

        $pesanan = Pesanan::query()
            ->where('kode_pendek', strtoupper($data['kode_pendek']))
            ->first();

        if ($pesanan === null) {
            return back()->withErrors(['kode_pendek' => 'Pesanan dengan kode tersebut tidak ditemukan.'])->withInput();
        }

        return redirect()->route('pos.scan.token', $pesanan->token_publik);
    }

    public function scanToken(string $tokenPublik): RedirectResponse
    {
        $pesanan = Pesanan::query()->where('token_publik', $tokenPublik)->firstOrFail();

        return redirect()->route('pos.bayar.show', $pesanan->token_publik);
    }

    public function tampilkanPembayaran(string $tokenPublik): View
    {
        $pesanan = Pesanan::query()
            ->where('token_publik', $tokenPublik)
            ->with(['meja', 'itemPesanan'])
            ->firstOrFail();

        Gate::authorize('bayar', $pesanan);

        return view('pos.pembayaran', ['pesanan' => $pesanan]);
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

    public function bayar(CatatPembayaranRequest $request, Pesanan $pesanan, CashierService $cashierService): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        /** @var MetodeBayar $metode */
        $metode = $request->enum('metode_bayar', MetodeBayar::class);

        $versi = $request->integer('versi');
        $uangDiterima = $request->filled('uang_diterima') ? $request->integer('uang_diterima') : null;

        if ($pesanan->status === StatusPesanan::MenungguBayar) {
            $cashierService->terimaPembayaran($pesanan, $metode, $uangDiterima, $versi, $aktor);
        } else {
            $cashierService->tandaiLunas($pesanan, $metode, $versi, $uangDiterima, $aktor);
        }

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
