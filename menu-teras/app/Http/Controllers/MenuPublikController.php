<?php

namespace App\Http\Controllers;

use App\Enums\SumberPesanan;
use App\Http\Requests\Pesanan\SimpanPesananPublikRequest;
use App\Http\Requests\Pesanan\UbahPesananPublikRequest;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MenuPublikController extends Controller
{
    public function index(Request $request): View
    {
        $jamBuka = Pengaturan::query()->where('kunci', 'jam_buka')->value('nilai') ?? '08:00';
        $adaParamMeja = $request->has('meja');

        $meja = null;
        $mejaTidakDikenal = false;

        if ($adaParamMeja) {
            $kodeMeja = trim((string) $request->query('meja', ''));
            if ($kodeMeja !== '') {
                $meja = Meja::query()
                    ->where('kode_qr', $kodeMeja)
                    ->orWhere('nomor', $kodeMeja)
                    ->first();
            }

            if ($meja === null) {
                $mejaTidakDikenal = true;
            }
        }

        $kategoriList = collect();
        if ($meja !== null) {
            $kategoriList = KategoriMenu::query()
                ->orderBy('urutan')
                ->with(['menuItems' => function ($query): void {
                    $query->where('aktif', true)
                        ->orderBy('nama')
                        ->with('varian');
                }])
                ->get();
        }

        return view('publik.menu', [
            'jamBuka' => $jamBuka,
            'adaParamMeja' => $adaParamMeja,
            'meja' => $meja,
            'mejaTidakDikenal' => $mejaTidakDikenal,
            'kategoriList' => $kategoriList,
        ]);
    }

    public function store(SimpanPesananPublikRequest $request, OrderService $orderService): RedirectResponse
    {
        $meja = Meja::query()->findOrFail($request->integer('meja_id'));

        /** @var array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}> $items */
        $items = $request->validated('items');

        $pesanan = $orderService->buat(
            meja: $meja,
            namaPemesan: $request->string('nama_pemesan')->toString(),
            items: $items,
            sumber: SumberPesanan::Qr,
        );

        /** @var array<int, int> $riwayat */
        $riwayat = $request->session()->get('pesanan_qr_ids', []);
        $riwayat[] = $pesanan->id;
        $request->session()->put('pesanan_qr_ids', array_values(array_unique($riwayat)));

        return redirect()
            ->route('publik.pesanan.show', $pesanan)
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} berhasil dikirim.");
    }

    public function show(Request $request, Pesanan $pesanan): View
    {
        $this->pastikanMilikSesi($request, $pesanan);

        $pesanan->load(['meja', 'itemPesanan', 'tiket']);
        $bolehUbahAtauBatal = Gate::forUser(null)->allows('ubah', $pesanan);

        $menuAktif = $bolehUbahAtauBatal
            ? MenuItem::query()->where('aktif', true)->where('sold_out', false)->with('varian')->orderBy('nama')->get()
            : collect();

        return view('publik.pesanan', [
            'pesanan' => $pesanan,
            'bolehUbahAtauBatal' => $bolehUbahAtauBatal,
            'menuAktif' => $menuAktif,
        ]);
    }

    public function update(UbahPesananPublikRequest $request, Pesanan $pesanan, OrderService $orderService): RedirectResponse
    {
        /** @var array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}> $items */
        $items = $request->validated('items');

        $orderService->ubah(
            pesanan: $pesanan,
            namaPemesan: $request->string('nama_pemesan')->toString(),
            items: $items,
        );

        return redirect()
            ->route('publik.pesanan.show', $pesanan)
            ->with('sukses', 'Pesanan berhasil diperbarui.');
    }

    public function batal(Request $request, Pesanan $pesanan, OrderService $orderService): RedirectResponse
    {
        $this->pastikanMilikSesi($request, $pesanan);
        Gate::forUser(null)->authorize('batal', $pesanan);

        $orderService->batal($pesanan, 'Dibatalkan oleh pelanggan');

        return redirect()
            ->route('publik.pesanan.show', $pesanan)
            ->with('sukses', 'Pesanan berhasil dibatalkan.');
    }

    private function pastikanMilikSesi(Request $request, Pesanan $pesanan): void
    {
        /** @var array<int, int> $pesananIds */
        $pesananIds = $request->session()->get('pesanan_qr_ids', []);

        if (! in_array($pesanan->id, $pesananIds, true)) {
            abort(403, 'Pesanan tidak ditemukan pada sesi ini.');
        }
    }
}
