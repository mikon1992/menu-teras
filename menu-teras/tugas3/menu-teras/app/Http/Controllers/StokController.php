<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stok\KoreksiStokRequest;
use App\Http\Requests\Stok\SimpanBahanRequest;
use App\Http\Requests\Stok\SimpanResepRequest;
use App\Http\Requests\Stok\StokMasukRequest;
use App\Models\Bahan;
use App\Models\MenuItem;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Services\LogService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StokController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    public function index(): View
    {
        $bahanList = Bahan::query()->orderBy('nama')->get();
        $bahanMenipis = $this->stockService->bahanMenipis();

        $menuList = MenuItem::query()
            ->with(['kategori', 'resep.bahan'])
            ->orderBy('kategori_id')
            ->orderBy('nama')
            ->get()
            ->map(function (MenuItem $menu): array {
                return [
                    'menu' => $menu,
                    'hpp' => $this->stockService->hitungHppMenu($menu),
                ];
            });

        $mutasiTerbaru = MutasiStok::query()
            ->with(['bahan', 'pesanan'])
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('stok.index', [
            'bahanList' => $bahanList,
            'bahanMenipis' => $bahanMenipis,
            'menuList' => $menuList,
            'mutasiTerbaru' => $mutasiTerbaru,
        ]);
    }

    public function storeBahan(SimpanBahanRequest $request): RedirectResponse
    {
        $bahan = Bahan::create([
            'nama' => $request->string('nama')->toString(),
            'satuan' => $request->string('satuan')->toString(),
            'stok' => round((float) $request->input('stok', 0), 3),
            'stok_minimum' => round((float) $request->input('stok_minimum'), 3),
            'harga_satuan' => $request->integer('harga_satuan'),
        ]);

        LogService::catat('tambah_bahan', 'bahan', $bahan->id, ['nama' => $bahan->nama]);

        return redirect()->route('stok.index')->with('sukses', "Bahan {$bahan->nama} ditambahkan.");
    }

    public function updateBahan(SimpanBahanRequest $request, Bahan $bahan): RedirectResponse
    {
        $bahan->update([
            'nama' => $request->string('nama')->toString(),
            'satuan' => $request->string('satuan')->toString(),
            'stok_minimum' => round((float) $request->input('stok_minimum'), 3),
            'harga_satuan' => $request->integer('harga_satuan'),
        ]);

        LogService::catat('ubah_bahan', 'bahan', $bahan->id, ['nama' => $bahan->nama]);

        return redirect()->route('stok.index')->with('sukses', "Bahan {$bahan->nama} diperbarui.");
    }

    public function destroyBahan(Bahan $bahan): RedirectResponse
    {
        if ($bahan->resep()->exists()) {
            return redirect()->route('stok.index')->with('galat', 'Bahan masih dipakai di resep menu.');
        }

        $id = $bahan->id;
        $nama = $bahan->nama;
        $bahan->delete();

        LogService::catat('hapus_bahan', 'bahan', $id, ['nama' => $nama]);

        return redirect()->route('stok.index')->with('sukses', "Bahan {$nama} dihapus.");
    }

    public function stokMasuk(StokMasukRequest $request, Bahan $bahan): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        $this->stockService->masuk($bahan, (float) $request->input('jumlah'), $aktor);

        return redirect()->route('stok.index')->with('sukses', "Stok masuk untuk {$bahan->nama} dicatat.");
    }

    public function koreksiStok(KoreksiStokRequest $request, Bahan $bahan): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        $this->stockService->koreksi($bahan, (float) $request->input('stok_baru'), $aktor);

        return redirect()->route('stok.index')->with('sukses', "Koreksi stok {$bahan->nama} dicatat.");
    }

    public function simpanResep(SimpanResepRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $bahanId = $request->integer('bahan_id');
        $jumlahPakai = round((float) $request->input('jumlah_pakai'), 3);

        $menuItem->bahan()->syncWithoutDetaching([
            $bahanId => ['jumlah_pakai' => $jumlahPakai],
        ]);

        LogService::catat('simpan_resep', 'menu_item', $menuItem->id, [
            'bahan_id' => $bahanId,
            'jumlah_pakai' => $jumlahPakai,
        ]);

        return redirect()->route('stok.index')->with('sukses', "Resep untuk {$menuItem->nama} diperbarui.");
    }

    public function hapusResep(MenuItem $menuItem, Bahan $bahan): RedirectResponse
    {
        $menuItem->bahan()->detach($bahan->id);

        LogService::catat('hapus_resep', 'menu_item', $menuItem->id, [
            'bahan_id' => $bahan->id,
        ]);

        return redirect()->route('stok.index')->with('sukses', "Bahan {$bahan->nama} dihapus dari resep {$menuItem->nama}.");
    }
}
