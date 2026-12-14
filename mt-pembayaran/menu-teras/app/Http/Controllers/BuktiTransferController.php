<?php

namespace App\Http\Controllers;

use App\Enums\MetodeBayar;
use App\Enums\StatusPesanan;
use App\Http\Requests\Bukti\UnggahBuktiTransferRequest;
use App\Models\BuktiTransfer;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Services\LogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuktiTransferController extends Controller
{
    public function index(): View
    {
        $pesananTransferBelumAdaBukti = Pesanan::query()
            ->where('status', '!=', StatusPesanan::Dibatalkan->value)
            ->where('metode_bayar', MetodeBayar::Transfer->value)
            ->whereDoesntHave('buktiTransfer')
            ->with('meja')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $riwayatBukti = BuktiTransfer::query()
            ->with(['pesanan.meja', 'diunggahOleh'])
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('bukti.index', [
            'pesananTransferBelumAdaBukti' => $pesananTransferBelumAdaBukti,
            'riwayatBukti' => $riwayatBukti,
        ]);
    }

    public function store(UnggahBuktiTransferRequest $request): RedirectResponse
    {
        $nomorPesanan = trim($request->string('nomor_pesanan')->toString());

        $pesanan = Pesanan::query()
            ->whereLike('nomor_pesanan', $nomorPesanan, caseSensitive: false)
            ->first();

        if ($pesanan === null) {
            throw ValidationException::withMessages([
                'nomor_pesanan' => 'Nomor pesanan tidak valid atau tidak ditemukan.',
            ]);
        }

        if ($pesanan->status === StatusPesanan::Dibatalkan) {
            throw ValidationException::withMessages([
                'nomor_pesanan' => 'Pesanan yang sudah dibatalkan tidak dapat diunggah bukti transfernya.',
            ]);
        }

        if ($pesanan->metode_bayar !== MetodeBayar::Transfer) {
            throw ValidationException::withMessages([
                'nomor_pesanan' => 'Pesanan ini bukan pesanan pembayaran transfer.',
            ]);
        }

        /** @var UploadedFile $file */
        $file = $request->file('foto');
        $path = $file->store('bukti-transfer', 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                'foto' => 'Gagal menyimpan file bukti transfer.',
            ]);
        }

        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        $bukti = BuktiTransfer::create([
            'pesanan_id' => $pesanan->id,
            'path_file' => $path,
            'diunggah_oleh' => $pengguna->id,
        ]);

        LogService::catat(
            aksi: 'unggah_bukti_transfer',
            entitas: 'bukti_transfer',
            entitasId: $bukti->id,
            detail: [
                'pesanan_id' => $pesanan->id,
                'nomor_pesanan' => $pesanan->nomor_pesanan,
                'path_file' => $path,
            ],
            pengguna: $pengguna,
        );

        return redirect()
            ->route('bukti.index')
            ->with('sukses', "Bukti transfer untuk {$pesanan->nomor_pesanan} berhasil diunggah.");
    }

    public function lihatFile(BuktiTransfer $buktiTransfer): StreamedResponse
    {
        if (! Storage::disk('local')->exists($buktiTransfer->path_file)) {
            abort(404, 'File bukti transfer tidak ditemukan.');
        }

        return Storage::disk('local')->response($buktiTransfer->path_file);
    }
}
