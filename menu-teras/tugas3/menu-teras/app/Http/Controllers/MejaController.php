<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanMejaRequest;
use App\Models\Meja;
use App\Services\QrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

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
        $meja = DB::transaction(function () use ($request): Meja {
            $kodeQr = $this->kodeBaru();

            return Meja::create([
                'nomor' => $request->string('nomor')->toString(),
                'kode_qr' => $kodeQr,
            ]);
        });

        return redirect()->route('owner.meja.index')->with('sukses', "Meja {$meja->nomor} berhasil ditambahkan.");
    }

    public function update(SimpanMejaRequest $request, Meja $meja): RedirectResponse
    {
        DB::transaction(function () use ($request, $meja): void {
            /** @var Meja $terkunci */
            $terkunci = Meja::query()->whereKey($meja->getKey())->lockForUpdate()->firstOrFail();

            $terkunci->update(['nomor' => $request->string('nomor')->toString()]);
        });

        return redirect()->route('owner.meja.index')->with('sukses', "Nomor meja {$meja->nomor} berhasil diperbarui.");
    }

    public function regenerate(Meja $meja): RedirectResponse
    {
        DB::transaction(function () use ($meja): void {
            /** @var Meja $terkunci */
            $terkunci = Meja::query()->whereKey($meja->getKey())->lockForUpdate()->firstOrFail();

            $terkunci->update(['kode_qr' => $this->kodeBaru()]);
        });

        return redirect()->route('owner.meja.index')->with('sukses', 'Kode QR meja berhasil diperbarui.');
    }

    public function destroy(Meja $meja): RedirectResponse
    {
        if ($meja->pesanan()->exists()) {
            return redirect()->route('owner.meja.index')->with('galat', 'Meja masih memiliki pesanan, sehingga tidak dapat dihapus.');
        }

        $nomor = $meja->nomor;
        $meja->delete();

        return redirect()->route('owner.meja.index')->with('sukses', "Meja {$nomor} berhasil dihapus.");
    }

    public function cetak(): View
    {
        $mejaList = Meja::query()->orderBy('nomor')->get();

        return view('owner.meja.cetak', ['mejaList' => $mejaList]);
    }

    public function download(Meja $meja): Response
    {
        $svg = app(QrService::class)->svg($meja->urlQr());

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="meja-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', $meja->nomor).'.svg"',
        ]);
    }

    private function kodeBaru(): string
    {
        do {
            $kode = Str::upper(Str::random(12));
        } while (Meja::query()->where('kode_qr', $kode)->exists());

        return $kode;
    }
}
