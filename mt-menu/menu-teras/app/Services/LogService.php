<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Auth;

class LogService
{
    /**
     * Catat aktivitas ke tabel log_aktivitas (append-only).
     *
     * @param  array<string, mixed>  $detail
     */
    public static function catat(
        string $aksi,
        string $entitas,
        ?int $entitasId = null,
        array $detail = [],
        ?Pengguna $pengguna = null,
    ): LogAktivitas {
        $aktor = $pengguna ?? Auth::user();

        return LogAktivitas::create([
            'pengguna_id' => $aktor instanceof Pengguna ? $aktor->id : null,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'detail' => $detail,
            'waktu' => now(),
        ]);
    }
}
