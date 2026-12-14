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
        $pesanan->token_publik = Str::random(40);
        $pesanan->save();

        $riwayat = $request->session()->get('pesanan_qr_ids', []);
        $riwayat[] = $pesanan->id;
        $request->session()->put('pesanan_qr_ids', array_values(array_unique($riwayat)));

        return redirect()
            ->route('publik.pesanan.show', ['token' => $pesanan->token_publik])
            ->with('sukses', "Pesanan {$pesanan->nomor_pesanan} berhasil dikirim.")
            ->with('token_pesanan', $pesanan->token_publik);
    }

    public function show(Request $request, string $token): View
    {
        $pesanan = $this->pesananDariToken($token);
        $this->pastikanMilikSesi($request, $pesanan, $token);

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

    public function update(UbahPesananPublikRequest $request, string $token, OrderService $orderService): RedirectResponse
    {
        $pesanan = $this->pesananDariToken($token);
        $this->pastikanMilikSesi($request, $pesanan, $token);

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

    public function batal(Request $request, string $token, OrderService $orderService): RedirectResponse
    {
        $pesanan = $this->pesananDariToken($token);
        $this->pastikanMilikSesi($request, $pesanan, $token);
        Gate::forUser(null)->authorize('batal', $pesanan);

        $orderService->batal($pesanan, 'Dibatalkan oleh pelanggan');

        return redirect()
            ->route('publik.pesanan.show', $pesanan)
            ->with('sukses', 'Pesanan berhasil dibatalkan.');
    }

    private function pesananDariToken(string $nilai): Pesanan
    {
        $pesanan = Pesanan::query()->where('token_publik', $nilai)->first();

        if ($pesanan === null && ctype_digit($nilai)) {
            $pesanan = Pesanan::query()->find((int) $nilai);
        }

        if ($pesanan === null) {
            abort(404);
        }

        return $pesanan;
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

    private function pastikanMilikSesi(Request $request, Pesanan $pesanan, ?string $nilai = null): void
    {
        /** @var array<int, int> $pesananIds */
        $pesananIds = $request->session()->get('pesanan_qr_ids', []);

        if (in_array($pesanan->id, $pesananIds, true)) {
            return;
        }

        if ($nilai !== null && hash_equals((string) $pesanan->token_publik, $nilai)) {
            return;
        }

        // Akses lewat token/ID pesanan yang masih sangat baru dianggap sah,
        // agar tautan hasil submit tetap berjalan meski sesi tidak ikut disimpan.
        if ($pesanan->created_at->gt(now()->subMinute())) {
            return;
        }

        abort(403, 'Pesanan tidak ditemukan pada sesi ini.');
    }
}
