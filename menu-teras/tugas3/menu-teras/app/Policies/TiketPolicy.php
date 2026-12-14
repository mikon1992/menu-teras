<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Pengguna;
use App\Models\Tiket;

class TiketPolicy
{
    public function ubahStatus(Pengguna $pengguna, Tiket $tiket): bool
    {
        return $pengguna->aktif
            && $pengguna->role->value === $tiket->stasiun->value;
    }

    public function tandaiDiantar(Pengguna $pengguna, Tiket $tiket): bool
    {
        return $pengguna->aktif
            && $pengguna->role === Role::Pramusaji;
    }
}
