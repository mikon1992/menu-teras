<?php

namespace App\Http\Controllers;

use App\Http\Requests\Villa\SimpanSewaTempatRequest;
use App\Models\Pengguna;
use App\Models\SewaTempat;
use App\Services\LogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SewaController extends Controller
{
    public function index(): View
    {
        $sewaList = SewaTempat::query()
            ->with('dicatatOleh')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        return view('sewa.index', [
            'sewaList' => $sewaList,
        ]);
    }

    public function store(SimpanSewaTempatRequest $request): RedirectResponse
    {
        /** @var Pengguna $aktor */
        $aktor = $request->user();

        $sewa = SewaTempat::create([
            'penyewa' => $request->string('penyewa')->toString(),
            'unit' => $request->string('unit')->toString(),
            'tanggal_mulai' => $request->string('tanggal_mulai')->toString(),
            'tanggal_selesai' => $request->string('tanggal_selesai')->toString(),
            'tarif' => $request->integer('tarif'),
            'dicatat_oleh' => $aktor->id,
        ]);

        LogService::catat('catat_sewa_tempat', 'sewa_tempat', $sewa->id, [
            'penyewa' => $sewa->penyewa,
            'unit' => $sewa->unit,
            'tarif' => $sewa->tarif,
        ], $aktor);

        return redirect()
            ->route('sewa.index')
            ->with('sukses', "Sewa tempat unit {$sewa->unit} untuk {$sewa->penyewa} dicatat.");
    }
}
