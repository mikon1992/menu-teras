<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Akun\SimpanPenggunaRequest;
use App\Http\Requests\Akun\UbahPenggunaRequest;
use App\Models\Pengguna;
use App\Services\LogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Pengguna::class);

        $daftarPengguna = Pengguna::query()
            ->orderBy('id')
            ->get();

        return view('akun.index', [
            'daftarPengguna' => $daftarPengguna,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Pengguna::class);

        return view('akun.create', [
            'daftarRole' => Role::cases(),
        ]);
    }

    public function store(SimpanPenggunaRequest $request): RedirectResponse
    {
        $pengguna = Pengguna::create([
            'nama' => $request->string('nama')->toString(),
            'username' => $request->string('username')->toString(),
            'role' => $request->enum('role', Role::class),
            'pin' => $request->string('pin')->toString(),
            'is_owner_utama' => false,
            'akses_villa' => $request->boolean('akses_villa'),
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogService::catat(
            aksi: 'tambah_pengguna',
            entitas: 'pengguna',
            entitasId: $pengguna->id,
            detail: [
                'username' => $pengguna->username,
                'role' => $pengguna->role->value,
                'akses_villa' => $pengguna->akses_villa,
                'aktif' => $pengguna->aktif,
            ],
        );

        return redirect()
            ->route('akun.index')
            ->with('sukses', "Akun {$pengguna->nama} berhasil ditambahkan.");
    }

    public function edit(Pengguna $pengguna): View
    {
        Gate::authorize('update', $pengguna);

        return view('akun.edit', [
            'pengguna' => $pengguna,
            'daftarRole' => Role::cases(),
        ]);
    }

    public function update(UbahPenggunaRequest $request, Pengguna $pengguna): RedirectResponse
    {
        $data = [
            'nama' => $request->string('nama')->toString(),
            'username' => $request->string('username')->toString(),
            'role' => $request->enum('role', Role::class),
            'akses_villa' => $request->boolean('akses_villa'),
            'aktif' => $pengguna->is_owner_utama ? true : $request->boolean('aktif'),
        ];

        if ($request->filled('pin')) {
            $data['pin'] = $request->string('pin')->toString();
        }

        $pengguna->update($data);

        LogService::catat(
            aksi: 'ubah_pengguna',
            entitas: 'pengguna',
            entitasId: $pengguna->id,
            detail: [
                'username' => $pengguna->username,
                'role' => $pengguna->role->value,
                'akses_villa' => $pengguna->akses_villa,
                'aktif' => $pengguna->aktif,
                'pin_diubah' => $request->filled('pin'),
            ],
        );

        return redirect()
            ->route('akun.index')
            ->with('sukses', "Akun {$pengguna->nama} berhasil diperbarui.");
    }

    public function toggleAktif(Request $request, Pengguna $pengguna): RedirectResponse
    {
        Gate::authorize('toggleAktif', $pengguna);

        if ($pengguna->id === $request->user()?->id || $pengguna->is_owner_utama) {
            return redirect()
                ->route('akun.index')
                ->with('galat', 'Akun Owner Utama tidak dapat dinonaktifkan.');
        }

        $pengguna->update([
            'aktif' => ! $pengguna->aktif,
        ]);

        LogService::catat(
            aksi: $pengguna->aktif ? 'aktifkan_pengguna' : 'nonaktifkan_pengguna',
            entitas: 'pengguna',
            entitasId: $pengguna->id,
            detail: [
                'username' => $pengguna->username,
                'aktif' => $pengguna->aktif,
            ],
        );

        $statusLabel = $pengguna->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('akun.index')
            ->with('sukses', "Akun {$pengguna->nama} berhasil {$statusLabel}.");
    }

    public function lihatPin(Request $request, Pengguna $pengguna): View|JsonResponse
    {
        Gate::authorize('lihatPin', $pengguna);

        LogService::catat(
            aksi: 'lihat_pin',
            entitas: 'pengguna',
            entitasId: $pengguna->id,
            detail: [
                'target_username' => $pengguna->username,
            ],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $pengguna->id,
                'username' => $pengguna->username,
                'pin' => $pengguna->pin,
            ]);
        }

        return view('akun.pin', [
            'pengguna' => $pengguna,
            'pinPlaintext' => $pengguna->pin,
        ]);
    }
}
