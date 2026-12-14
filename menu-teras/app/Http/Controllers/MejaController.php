<?php

namespace App\Http\Controllers;

use App\Http\Requests\Meja\SimpanMejaRequest;
use App\Models\Meja;
use App\Services\LogService;
use App\Services\QrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MejaController extends Controller
{
    public function index(): View
    {
        $mejaList = Meja::query()
            ->withCount('pesanan')
            ->orderBy('nomor')
            ->get();

        return view('owner.meja.index', ['mejaList' => $mejaList]);
    }

    public function store(SimpanMejaRequest $request): RedirectResponse
    {
        $meja = Meja::create([
            'nomor' => $request->string('nomor')->toString(),
            'kode_qr' => $this->buatKodeQr(),
        ]);

        LogService::catat('tambah_meja', 'meja', $meja->id, [
            'nomor' => $meja->nomor,
            'kode_qr' => $meja->kode_qr,
        ]);

        return redirect()->route('meja.index')->with('sukses', 'Meja berhasil ditambahkan.');
    }

    public function update(SimpanMejaRequest $request, Meja $meja): RedirectResponse
    {
        $meja->update(['nomor' => $request->string('nomor')->toString()]);

        LogService::catat('ubah_meja', 'meja', $meja->id, ['nomor' => $meja->nomor]);

        return redirect()->route('meja.index')->with('sukses', 'Nomor meja berhasil diperbarui.');
    }

    public function regenerate(Meja $meja): RedirectResponse
    {
        $kodeLama = $meja->kode_qr;
        $meja->update(['kode_qr' => $this->buatKodeQr()]);

        LogService::catat('regenerate_kode_qr', 'meja', $meja->id, [
            'kode_lama' => $kodeLama,
            'kode_baru' => $meja->kode_qr,
        ]);

        return redirect()
            ->route('meja.index')
            ->with('sukses', "Kode QR meja {$meja->nomor} telah diperbarui; QR lama tidak berlaku.");
    }

    public function destroy(Meja $meja): RedirectResponse
    {
        if ($meja->pesanan()->exists()) {
            return redirect()->route('meja.index')->with('galat', 'Meja tidak bisa dihapus karena memiliki pesanan.');
        }

        $id = $meja->id;
        $nomor = $meja->nomor;
        $meja->delete();

        LogService::catat('hapus_meja', 'meja', $id, ['nomor' => $nomor]);

        return redirect()->route('meja.index')->with('sukses', "Meja {$nomor} berhasil dihapus.");
    }

    public function qr(Meja $meja): Response
    {
        $svg = app(QrService::class)->svg($meja->urlQr());

        return response($svg)
            ->header('Content-Type', 'image/svg+xml; charset=utf-8')
            ->header('Cache-Control', 'no-store');
    }

    public function cetak(): View
    {
        $mejaList = Meja::query()->orderBy('nomor')->get();

        return view('owner.meja.cetak', ['mejaList' => $mejaList]);
    }

    private function buatKodeQr(): string
    {
        do {
            $kode = Str::upper(Str::random(24));
        } while (Meja::query()->where('kode_qr', $kode)->exists());

        return $kode;
    }
}
