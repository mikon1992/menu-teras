<?php

namespace App\Http\Controllers;

use App\Enums\Stasiun;
use App\Http\Requests\Menu\SimpanJamBukaRequest;
use App\Http\Requests\Menu\SimpanKategoriRequest;
use App\Http\Requests\Menu\SimpanMenuItemRequest;
use App\Http\Requests\Menu\SimpanVarianRequest;
use App\Models\KategoriMenu;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\VarianMenu;
use App\Services\LogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KelolaMenuController extends Controller
{
    public function index(): View
    {
        $jamBuka = Pengaturan::query()->where('kunci', 'jam_buka')->value('nilai') ?? '08:00';
        $kategoriList = KategoriMenu::query()->orderBy('urutan')->orderBy('nama')->get();
        $menuList = MenuItem::query()->with(['kategori', 'varian'])->orderBy('kategori_id')->orderBy('nama')->get();

        return view('menu.index', [
            'jamBuka' => $jamBuka,
            'kategoriList' => $kategoriList,
            'menuList' => $menuList,
            'stasiunList' => Stasiun::cases(),
        ]);
    }

    public function updateJamBuka(SimpanJamBukaRequest $request): RedirectResponse
    {
        $pengaturan = Pengaturan::updateOrCreate(
            ['kunci' => 'jam_buka'],
            ['nilai' => $request->string('jam_buka')->toString()],
        );

        LogService::catat('ubah_jam_buka', 'pengaturan', $pengaturan->id, [
            'jam_buka' => $pengaturan->nilai,
        ]);

        return redirect()->route('menu.index')->with('sukses', 'Jam buka berhasil diperbarui.');
    }

    public function storeKategori(SimpanKategoriRequest $request): RedirectResponse
    {
        $kategori = KategoriMenu::create([
            'nama' => $request->string('nama')->toString(),
            'urutan' => $request->integer('urutan'),
        ]);

        LogService::catat('tambah_kategori', 'kategori_menu', $kategori->id, [
            'nama' => $kategori->nama,
        ]);

        return redirect()->route('menu.index')->with('sukses', 'Kategori berhasil ditambahkan.');
    }

    public function updateKategori(SimpanKategoriRequest $request, KategoriMenu $kategori): RedirectResponse
    {
        $kategori->update([
            'nama' => $request->string('nama')->toString(),
            'urutan' => $request->integer('urutan'),
        ]);

        LogService::catat('ubah_kategori', 'kategori_menu', $kategori->id, [
            'nama' => $kategori->nama,
        ]);

        return redirect()->route('menu.index')->with('sukses', 'Kategori berhasil diperbarui.');
    }

    public function destroyKategori(KategoriMenu $kategori): RedirectResponse
    {
        if ($kategori->menuItems()->exists()) {
            return redirect()->route('menu.index')->with('galat', 'Kategori masih memiliki item menu.');
        }

        $id = $kategori->id;
        $nama = $kategori->nama;
        $kategori->delete();

        LogService::catat('hapus_kategori', 'kategori_menu', $id, ['nama' => $nama]);

        return redirect()->route('menu.index')->with('sukses', 'Kategori berhasil dihapus.');
    }

    public function storeItem(SimpanMenuItemRequest $request): RedirectResponse
    {
        $item = MenuItem::create([
            'kategori_id' => $request->integer('kategori_id'),
            'nama' => $request->string('nama')->toString(),
            'harga' => $request->integer('harga'),
            'stasiun' => $request->enum('stasiun', Stasiun::class),
            'sold_out' => $request->boolean('sold_out'),
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogService::catat('tambah_menu_item', 'menu_item', $item->id, [
            'nama' => $item->nama,
            'harga' => $item->harga,
        ]);

        return redirect()->route('menu.index')->with('sukses', "Menu {$item->nama} berhasil ditambahkan.");
    }

    public function updateItem(SimpanMenuItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update([
            'kategori_id' => $request->integer('kategori_id'),
            'nama' => $request->string('nama')->toString(),
            'harga' => $request->integer('harga'),
            'stasiun' => $request->enum('stasiun', Stasiun::class),
            'sold_out' => $request->boolean('sold_out'),
            'aktif' => $request->boolean('aktif'),
        ]);

        LogService::catat('ubah_menu_item', 'menu_item', $menuItem->id, [
            'nama' => $menuItem->nama,
            'harga' => $menuItem->harga,
            'aktif' => $menuItem->aktif,
        ]);

        return redirect()->route('menu.index')->with('sukses', "Menu {$menuItem->nama} berhasil diperbarui.");
    }

    public function destroyItem(MenuItem $menuItem): RedirectResponse
    {
        if ($menuItem->itemPesanan()->exists()) {
            return redirect()->route('menu.index')->with('galat', 'Menu sudah pernah dipesan. Nonaktifkan saja agar riwayat pesanan tetap aman.');
        }

        $id = $menuItem->id;
        $nama = $menuItem->nama;
        $menuItem->delete();

        LogService::catat('hapus_menu_item', 'menu_item', $id, ['nama' => $nama]);

        return redirect()->route('menu.index')->with('sukses', "Menu {$nama} berhasil dihapus.");
    }

    public function storeVarian(SimpanVarianRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $varian = VarianMenu::create([
            'menu_item_id' => $menuItem->id,
            'nama' => $request->string('nama')->toString(),
            'tambahan_harga' => $request->integer('tambahan_harga'),
        ]);

        LogService::catat('tambah_varian_menu', 'varian_menu', $varian->id, [
            'menu_item_id' => $menuItem->id,
            'nama' => $varian->nama,
            'tambahan_harga' => $varian->tambahan_harga,
        ]);

        return redirect()->route('menu.index')->with('sukses', "Varian {$varian->nama} ditambahkan.");
    }

    public function updateVarian(SimpanVarianRequest $request, VarianMenu $varian): RedirectResponse
    {
        $varian->update([
            'nama' => $request->string('nama')->toString(),
            'tambahan_harga' => $request->integer('tambahan_harga'),
        ]);

        LogService::catat('ubah_varian_menu', 'varian_menu', $varian->id, [
            'nama' => $varian->nama,
            'tambahan_harga' => $varian->tambahan_harga,
        ]);

        return redirect()->route('menu.index')->with('sukses', "Varian {$varian->nama} diperbarui.");
    }

    public function destroyVarian(VarianMenu $varian): RedirectResponse
    {
        if ($varian->itemPesanan()->exists()) {
            return redirect()->route('menu.index')->with('galat', 'Varian sudah dipakai pada riwayat pesanan.');
        }

        $id = $varian->id;
        $nama = $varian->nama;
        $varian->delete();

        LogService::catat('hapus_varian_menu', 'varian_menu', $id, ['nama' => $nama]);

        return redirect()->route('menu.index')->with('sukses', "Varian {$nama} dihapus.");
    }
}
