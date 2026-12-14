<?php

namespace App\Http\Controllers;

use App\Enums\FrekuensiTugas;
use App\Enums\Role;
use App\Models\IsianTugas;
use App\Models\Pengguna;
use App\Models\SewaTempat;
use App\Models\Tugas;
use App\Services\LogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VillaController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $tanggalIni = now()->timezone('Asia/Jakarta')->toDateString();

        $tugasVilla = Tugas::query()
            ->where('role_target', Role::Villa->value)
            ->with(['isianTugas' => fn ($q) => $q->with('pegawai')->orderByDesc('tanggal')->orderByDesc('id')])
            ->orderBy('judul')
            ->get()
            ->map(function (Tugas $tugas) use ($tanggalIni): array {
                $selesaiHariIni = $tugas->isianTugas->first(
                    fn (IsianTugas $i): bool => $i->selesai && $i->tanggal->toDateString() === $tanggalIni,
                );

                return [
                    'tugas' => $tugas,
                    'sudah_selesai' => $selesaiHariIni !== null,
                    'isian' => $selesaiHariIni,
                ];
            });

        $sewaList = SewaTempat::query()
            ->with('dicatatOleh')
            ->orderByDesc('tanggal_mulai')
            ->limit(20)
            ->get();

        return view('villa.index', [
            'pengguna' => $pengguna,
            'tugasVilla' => $tugasVilla,
            'sewaList' => $sewaList,
            'frekuensiList' => FrekuensiTugas::cases(),
        ]);
    }

    public function storeTugas(Request $request): RedirectResponse
    {
        Gate::authorize('kelola', Tugas::class);

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'frekuensi' => ['required', Rule::enum(FrekuensiTugas::class)],
        ]);

        $tugas = Tugas::create([
            'judul' => trim((string) $validated['judul']),
            'frekuensi' => $validated['frekuensi'],
            'role_target' => Role::Villa->value,
        ]);

        LogService::catat('tambah_tugas_villa', 'tugas', $tugas->id, [
            'judul' => $tugas->judul,
            'frekuensi' => $tugas->frekuensi->value,
        ]);

        return redirect()->route('villa.index')->with('sukses', "Tugas Villa '{$tugas->judul}' ditambahkan.");
    }

    public function destroyTugas(Tugas $tugas): RedirectResponse
    {
        Gate::authorize('kelola', Tugas::class);

        $id = $tugas->id;
        $judul = $tugas->judul;
        $tugas->delete();

        LogService::catat('hapus_tugas_villa', 'tugas', $id, ['judul' => $judul]);

        return redirect()->route('villa.index')->with('sukses', "Tugas Villa '{$judul}' dihapus.");
    }

    public function centang(Request $request, Tugas $tugas): RedirectResponse
    {
        Gate::authorize('centang', $tugas);

        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $tanggal = now()->timezone('Asia/Jakarta')->toDateString();

        $isian = IsianTugas::updateOrCreate(
            [
                'tugas_id' => $tugas->id,
                'pegawai_id' => $pengguna->id,
                'tanggal' => $tanggal,
            ],
            [
                'selesai' => true,
            ],
        );

        LogService::catat('centang_tugas_villa', 'isian_tugas', $isian->id, [
            'tugas_id' => $tugas->id,
            'judul' => $tugas->judul,
            'tanggal' => $tanggal,
        ], $pengguna);

        return redirect()->route('villa.index')->with('sukses', "Tugas Villa '{$tugas->judul}' ditandai selesai.");
    }
}
