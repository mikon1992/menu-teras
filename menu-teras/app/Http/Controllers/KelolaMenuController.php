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
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KelolaMenuController extends Controller
{
    public function index(): View
    {
        $jamBuka = Pengaturan::query()->where('kunci', 'jam_buka')->value('nilai') ?? '08:00';
        $kategoriList = KategoriMenu::query()->orderBy('urutan')->orderBy('nama')->get();
        $menuList = MenuItem::query()->with(['kategori', 'varian'])->get()
            ->sortBy(fn (MenuItem $item): array => [
                (int) ($item->kategori?->urutan ?? 0),
                (int) $item->urutan,
                $item->nama,
            ])
            ->values();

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
            'deskripsi' => $this->teksTambahan($request, 'deskripsi'),
            'foto_path' => $this->simpanFoto($request->file('foto_path')),
            'harga' => $request->integer('harga'),
            'urutan' => $request->input('urutan') === null ? 0 : (int) $request->input('urutan'),
            'stasiun' => $request->enum('stasiun', Stasiun::class),
            'sold_out' => $request->boolean('sold_out'),
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogService::catat('tambah_menu_item', 'menu_item', $item->id, [
            'nama' => $item->nama,
            'harga' => $item->harga,
            'urutan' => $item->urutan,
        ]);

        return redirect()->route('menu.index')->with('sukses', "Menu {$item->nama} berhasil ditambahkan.");
    }

    public function updateItem(SimpanMenuItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $data = [
            'kategori_id' => $request->integer('kategori_id'),
            'nama' => $request->string('nama')->toString(),
            'deskripsi' => $this->teksTambahan($request, 'deskripsi'),
            'harga' => $request->integer('harga'),
            'urutan' => $request->input('urutan') === null ? (int) $menuItem->urutan : (int) $request->input('urutan'),
            'stasiun' => $request->enum('stasiun', Stasiun::class),
            'sold_out' => $request->boolean('sold_out'),
            'aktif' => $request->boolean('aktif'),
        ];

        if ($request->hasFile('foto_path')) {
            $this->hapusFoto($menuItem->foto_path);
            $data['foto_path'] = $this->simpanFoto($request->file('foto_path'));
        }

        if ($request->boolean('hapus_foto')) {
            $this->hapusFoto($menuItem->foto_path);
            $data['foto_path'] = null;
        }

        $menuItem->update($data);

        LogService::catat('ubah_menu_item', 'menu_item', $menuItem->id, [
            'nama' => $menuItem->nama,
            'harga' => $menuItem->harga,
            'aktif' => $menuItem->aktif,
            'urutan' => $menuItem->urutan,
        ]);

        return redirect()->route('menu.index')->with('sukses', "Menu {$menuItem->nama} berhasil diperbarui.");
    }

    public function toggleAktif(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update(['aktif' => ! $menuItem->aktif]);

        LogService::catat('toggle_aktif_menu_item', 'menu_item', $menuItem->id, [
            'aktif' => $menuItem->aktif,
        ]);

        return redirect()->route('menu.index')->with('sukses', 'Status aktif menu diperbarui.');
    }

    public function toggleHabis(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update(['sold_out' => ! $menuItem->sold_out]);

        LogService::catat('toggle_habis_menu_item', 'menu_item', $menuItem->id, [
            'sold_out' => $menuItem->sold_out,
        ]);

        return redirect()->route('menu.index')->with('sukses', 'Status habis menu diperbarui.');
    }

    public function duplikasiItem(MenuItem $menuItem): RedirectResponse
    {
        $baru = DB::transaction(function () use ($menuItem): MenuItem {
            $salinan = MenuItem::create([
                'kategori_id' => $menuItem->kategori_id,
                'nama' => $menuItem->nama.' (Salin)',
                'deskripsi' => $menuItem->deskripsi,
                'foto_path' => $menuItem->foto_path,
                'harga' => $menuItem->harga,
                'urutan' => $menuItem->urutan,
                'stasiun' => $menuItem->stasiun,
                'sold_out' => false,
                'aktif' => true,
            ]);

            foreach ($menuItem->varian as $varian) {
                VarianMenu::create([
                    'menu_item_id' => $salinan->id,
                    'nama' => $varian->nama,
                    'tambahan_harga' => $varian->tambahan_harga,
                ]);
            }

            return $salinan;
        });

        LogService::catat('duplikasi_menu_item', 'menu_item', $baru->id, [
            'sumber_id' => $menuItem->id,
            'nama' => $baru->nama,
        ]);

        return redirect()->route('menu.index')->with('sukses', "Menu {$baru->nama} berhasil diduplikasi.");
    }

    private function teksTambahan(Request $request, string $kolom): ?string
    {
        if (! $request->filled($kolom)) {
            return null;
        }

        return trim($request->string($kolom)->toString());
    }

    private function simpanFoto(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        $ekstensi = strtolower($file->extension());
        if (! in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ekstensi = 'jpg';
        }
        if ($ekstensi === 'jpeg') {
            $ekstensi = 'jpg';
        }

        $nama = Str::uuid().'.'.$ekstensi;
        $file->storeAs('menu', $nama, 'public');

        return 'menu/'.$nama;
    }

    private function hapusFoto(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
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
