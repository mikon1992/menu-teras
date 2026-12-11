<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Pengguna;
use App\Models\Tugas;

class TugasPolicy
{
    public function kelola(Pengguna $pengguna): bool
    {
        return $pengguna->aktif && $pengguna->role === Role::Owner;
    }

    public function buatAdhoc(Pengguna $pengguna): bool
    {
        return $pengguna->aktif && in_array($pengguna->role, [Role::Owner, Role::Kasir], true);
    }

    public function centang(Pengguna $pengguna, Tugas $tugas): bool
    {
        if (! $pengguna->aktif) {
            return false;
        }

        if ($pengguna->role === Role::Owner) {
            return true;
        }

        return $pengguna->role->value === $tugas->role_target;
    }
}
