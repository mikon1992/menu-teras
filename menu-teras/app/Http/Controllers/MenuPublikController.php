<?php

namespace App\Http\Controllers;

use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Http\Requests\Pesanan\SimpanPesananPublikRequest;
use App\Http\Requests\Pesanan\UbahPesananPublikRequest;
use App\Http\Requests\Ulasan\SimpanUlasanRequest;
use App\Models\ItemPesanan;
use App\Models\KategoriMenu;
use App\Models\Meja;
use App\Models\MenuItem;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Services\LogService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MenuPublikController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->has('masukan')) {
            return $this->tampilkanMasukan($request);
        }

        $jamBuka = Pengaturan::query()->where('kunci', 'jam_buka')->value('nilai') ?? '08:00';
        $adaParamMeja = $request->has('meja');

        $meja = null;
        $mejaTidakDikenal = false;

        if ($adaParamMeja) {
            $kodeMeja = trim((string) $request->query('meja', ''));
            if ($kodeMeja !== '') {
                $meja = Meja::query()
                    ->where('kode_qr', $kodeMeja)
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
                        ->orderBy('urutan')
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
        $meja = $request->meja();

        /** @var array<int, array{menu_item_id: int, varian_id?: int|null, jumlah: int, catatan?: string|null}> $items */
        $items = $request->validated('items');

        $pesanan = $orderService->buat(
            meja: $meja,
            namaPemesan: $request->string('nama_pemesan')->toString(),
            items: $items,
            sumber: SumberPesanan::Qr,
        );

        if (blank($pesanan->token_publik)) {
            $pesanan->update(['token_publik' => Str::random(48)]);
        }

        /** @var array<int, int> $riwayat */
        $riwayat = $request->session()->get('pesanan_qr_ids', []);
        $riwayat[] = $pesanan->id;
        $request->session()->put('pesanan_qr_ids', array_values(array_unique($riwayat)));

        return redirect()
            ->route('publik.pesanan.show', $pesanan)
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} berhasil dikirim.");
    }

    public function show(Request $request, string $value): View
    {
        $pesanan = $this->resolvePesanan($value);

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

    public function update(UbahPesananPublikRequest $request, string $value, OrderService $orderService): RedirectResponse
    {
        $pesanan = $this->resolvePesanan($value);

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

    public function batal(Request $request, string $value, OrderService $orderService): RedirectResponse
    {
        $pesanan = $this->resolvePesanan($value);
        $this->pastikanMilikSesi($request, $pesanan);
        Gate::forUser(null)->authorize('batal', $pesanan);

        $orderService->batal($pesanan, 'Dibatalkan oleh pelanggan');

        return redirect()
            ->route('publik.pesanan.show', $pesanan)
            ->with('sukses', 'Pesanan berhasil dibatalkan.');
    }

    public function simpanMasukan(SimpanUlasanRequest $request): RedirectResponse
    {
        $nomorPesanan = trim($request->string('nomor_pesanan')->toString());

        $pesanan = Pesanan::query()
            ->whereLike('nomor_pesanan', $nomorPesanan, caseSensitive: false)
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->first();

        if ($pesanan === null) {
            throw ValidationException::withMessages([
                'nomor_pesanan' => 'Pesanan tidak ditemukan.',
            ]);
        }

        $itemId = $request->integer('item_pesanan_id');

        $ulasan = DB::transaction(function () use ($pesanan, $itemId, $request): Ulasan {
            /** @var ItemPesanan|null $item */
            $item = ItemPesanan::query()
                ->whereKey($itemId)
                ->where('pesanan_id', $pesanan->id)
                ->with('tiket')
                ->lockForUpdate()
                ->first();

            if ($item === null) {
                throw ValidationException::withMessages([
                    'item_pesanan_id' => 'Item pesanan tidak ditemukan pada pesanan ini.',
                ]);
            }

            if ($item->tiket === null || $item->tiket->status !== StatusTiket::Diantar) {
                throw ValidationException::withMessages([
                    'item_pesanan_id' => 'Item ini belum diantar ke meja.',
                ]);
            }

            if (Ulasan::query()->where('item_pesanan_id', $item->id)->exists()) {
                throw ValidationException::withMessages([
                    'item_pesanan_id' => 'Item pesanan ini sudah pernah diulas.',
                ]);
            }

            $komentar = $request->filled('komentar')
                ? trim($request->string('komentar')->toString())
                : null;

            $ulasanBaru = Ulasan::create([
                'item_pesanan_id' => $item->id,
                'rating' => $request->integer('rating'),
                'komentar' => $komentar,
            ]);

            LogService::catat('kirim_ulasan', 'ulasan', $ulasanBaru->id, [
                'pesanan_id' => $pesanan->id,
                'nomor_pesanan' => $pesanan->nomor_pesanan,
                'item_pesanan_id' => $item->id,
                'rating' => $ulasanBaru->rating,
            ]);

            return $ulasanBaru;
        });

        return redirect()
            ->route('home', ['masukan' => $pesanan->nomor_pesanan])
            ->with('sukses', "Terima kasih, ulasan untuk {$pesanan->nomor_pesanan} telah diterima.");
    }

    private function tampilkanMasukan(Request $request): View
    {
        $nomor = trim((string) $request->query('masukan', ''));
        $pesanan = null;
        $itemDiantar = collect();

        if ($nomor !== '') {
            $pesanan = Pesanan::query()
                ->whereLike('nomor_pesanan', $nomor, caseSensitive: false)
                ->where('status', '!=', StatusPesanan::Dibatalkan->value)
                ->with(['meja', 'itemPesanan.tiket', 'itemPesanan.ulasan'])
                ->first();

            if ($pesanan !== null) {
                $itemDiantar = $pesanan->itemPesanan
                    ->filter(fn (ItemPesanan $item): bool => $item->tiket !== null && $item->tiket->status === StatusTiket::Diantar)
                    ->values();
            }
        }

        return view('publik.masukan', [
            'pesanan' => $pesanan,
            'itemDiantar' => $itemDiantar,
        ]);
    }

    private function resolvePesanan(string $value): Pesanan
    {
        $pesanan = ctype_digit($value)
            ? Pesanan::query()->where('id', (int) $value)->first()
            : Pesanan::query()->where('token_publik', $value)->first();

        if ($pesanan === null) {
            abort(404);
        }

        return $pesanan;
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
