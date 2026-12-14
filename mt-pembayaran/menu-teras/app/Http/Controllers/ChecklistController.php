<?php

namespace App\Http\Controllers;

use App\Enums\FrekuensiTugas;
use App\Enums\Role;
use App\Enums\StatusLaporanKerusakan;
use App\Http\Requests\Checklist\SimpanKerusakanRequest;
use App\Http\Requests\Checklist\SimpanTugasRequest;
use App\Http\Requests\Checklist\UbahStatusKerusakanRequest;
use App\Models\IsianTugas;
use App\Models\LaporanKerusakan;
use App\Models\Pengguna;
use App\Models\Tugas;
use App\Services\LogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChecklistController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();
        $sekarang = now()->timezone('Asia/Jakarta');

        $tugasQuery = Tugas::query()
            ->with(['isianTugas' => fn ($q) => $q->with('pegawai')->orderByDesc('tanggal')->orderByDesc('id')])
            ->orderBy('frekuensi')
            ->orderBy('judul');

        if ($pengguna->role !== Role::Owner) {
            $tugasQuery->where('role_target', $pengguna->role->value);
        }

        $tugasList = $tugasQuery->get()->map(function (Tugas $tugas) use ($sekarang): array {
            $mulaiPeriode = match ($tugas->frekuensi) {
                FrekuensiTugas::Pekanan => $sekarang->startOfWeek()->toDateString(),
                FrekuensiTugas::Bulanan => $sekarang->startOfMonth()->toDateString(),
                default => $sekarang->toDateString(),
            };
            $akhirPeriode = match ($tugas->frekuensi) {
                FrekuensiTugas::Pekanan => $sekarang->endOfWeek()->toDateString(),
                FrekuensiTugas::Bulanan => $sekarang->endOfMonth()->toDateString(),
                default => $sekarang->toDateString(),
            };

            $isianPeriode = $tugas->isianTugas->first(function (IsianTugas $isian) use ($mulaiPeriode, $akhirPeriode): bool {
                $tgl = $isian->tanggal->toDateString();

                return $isian->selesai && $tgl >= $mulaiPeriode && $tgl <= $akhirPeriode;
            });

            return [
                'tugas' => $tugas,
                'sudah_selesai' => $isianPeriode !== null,
                'isian_terbaru' => $isianPeriode,
            ];
        });

        $rekapIsian = $pengguna->role === Role::Owner
            ? IsianTugas::query()->with(['tugas', 'pegawai'])->orderByDesc('tanggal')->orderByDesc('id')->limit(30)->get()
            : collect();

        $kerusakanQuery = LaporanKerusakan::query()->with('pelapor')->orderByDesc('id');
        if ($pengguna->role !== Role::Owner) {
            $kerusakanQuery->where('pelapor_id', $pengguna->id);
        }

        return view('checklist.index', [
            'pengguna' => $pengguna,
            'tugasList' => $tugasList,
            'rekapIsian' => $rekapIsian,
            'laporanKerusakan' => $kerusakanQuery->get(),
            'frekuensiList' => $pengguna->role === Role::Kasir ? [FrekuensiTugas::Adhoc] : FrekuensiTugas::cases(),
            'roleList' => Role::cases(),
            'statusKerusakanList' => StatusLaporanKerusakan::cases(),
        ]);
    }

    public function storeTugas(SimpanTugasRequest $request): RedirectResponse
    {
        /** @var FrekuensiTugas $frekuensi */
        $frekuensi = $request->enum('frekuensi', FrekuensiTugas::class);

        $tugas = Tugas::create([
            'judul' => $request->string('judul')->toString(),
            'frekuensi' => $frekuensi,
            'role_target' => $request->string('role_target')->toString(),
        ]);

        LogService::catat('tambah_tugas', 'tugas', $tugas->id, [
            'judul' => $tugas->judul,
            'frekuensi' => $tugas->frekuensi->value,
            'role_target' => $tugas->role_target,
        ]);

        return redirect()->route('checklist.index')->with('sukses', "Tugas '{$tugas->judul}' ditambahkan.");
    }

    public function destroyTugas(Tugas $tugas): RedirectResponse
    {
        Gate::authorize('kelola', Tugas::class);

        $id = $tugas->id;
        $judul = $tugas->judul;
        $tugas->delete();

        LogService::catat('hapus_tugas', 'tugas', $id, ['judul' => $judul]);

        return redirect()->route('checklist.index')->with('sukses', "Tugas '{$judul}' dihapus.");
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

        LogService::catat('centang_tugas', 'isian_tugas', $isian->id, [
            'tugas_id' => $tugas->id,
            'judul' => $tugas->judul,
            'tanggal' => $tanggal,
        ], $pengguna);

        return redirect()->route('checklist.index')->with('sukses', "Tugas '{$tugas->judul}' ditandai selesai.");
    }

    public function storeKerusakan(SimpanKerusakanRequest $request): RedirectResponse
    {
        /** @var Pengguna $pengguna */
        $pengguna = $request->user();

        $laporan = LaporanKerusakan::create([
            'pelapor_id' => $pengguna->id,
            'fasilitas' => $request->string('fasilitas')->toString(),
            'deskripsi' => $request->string('deskripsi')->toString(),
            'status' => StatusLaporanKerusakan::Baru,
        ]);

        LogService::catat('buat_laporan_kerusakan', 'laporan_kerusakan', $laporan->id, [
            'fasilitas' => $laporan->fasilitas,
        ], $pengguna);

        return redirect()->route('checklist.index')->with('sukses', 'Laporan kerusakan berhasil dikirim.');
    }

    public function updateStatusKerusakan(UbahStatusKerusakanRequest $request, LaporanKerusakan $laporanKerusakan): RedirectResponse
    {
        /** @var StatusLaporanKerusakan $statusBaru */
        $statusBaru = $request->enum('status', StatusLaporanKerusakan::class);
        $statusLama = $laporanKerusakan->status->value;

        $laporanKerusakan->update(['status' => $statusBaru]);

        LogService::catat('ubah_status_kerusakan', 'laporan_kerusakan', $laporanKerusakan->id, [
            'fasilitas' => $laporanKerusakan->fasilitas,
            'dari' => $statusLama,
            'ke' => $statusBaru->value,
        ]);

        return redirect()->route('checklist.index')->with('sukses', 'Status laporan kerusakan diperbarui.');
    }
}
