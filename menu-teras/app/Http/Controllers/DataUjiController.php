<?php

namespace App\Http\Controllers;

use App\Models\ItemPesanan;
use App\Models\Pesanan;
use App\Models\Tiket;
use App\Services\LogService;
use App\Services\SinkronAppsScript;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DataUjiController extends Controller
{
    public function index(): View
    {
        Gate::authorize('owner-utama');

        $jumlahPesananUji = Pesanan::query()->where('is_uji', true)->count();

        return view('owner.data-uji', [
            'jumlahPesananUji' => $jumlahPesananUji,
        ]);
    }

    public function hapus(Request $request): RedirectResponse
    {
        Gate::authorize('owner-utama');

        $request->validate([
            'konfirmasi' => ['required', 'string', 'in:HAPUS'],
        ]);

        $ids = Pesanan::query()
            ->where('is_uji', true)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($ids === []) {
            return redirect()
                ->route('data-uji.index')
                ->with('sukses', 'Tidak ada data uji untuk dihapus.');
        }

        DB::transaction(function () use ($ids): void {
            ItemPesanan::query()->whereIn('pesanan_id', $ids)->delete();
            Tiket::query()->whereIn('pesanan_id', $ids)->delete();
            Pesanan::query()->whereIn('id', $ids)->delete();

            app(SinkronAppsScript::class)->hapusUntukPesanan($ids);

            LogService::catat(
                aksi: 'hapus_data_uji',
                entitas: 'data_uji',
                entitasId: null,
                detail: [
                    'jumlah_pesanan' => count($ids),
                    'id_pesanan' => $ids,
                ],
            );
        });

        return redirect()
            ->route('data-uji.index')
            ->with('sukses', 'Data uji berhasil dihapus: '.count($ids).' pesanan.');
    }
}
