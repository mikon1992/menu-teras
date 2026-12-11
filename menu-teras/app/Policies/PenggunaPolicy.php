<?php

namespace App\Policies;

use App\Models\Pengguna;

class PenggunaPolicy
{
    public function viewAny(Pengguna $pengguna): bool
    {
        return $pengguna->aktif && $pengguna->is_owner_utama;
    }

    public function view(Pengguna $pengguna, Pengguna $target): bool
    {
        return $pengguna->aktif && $pengguna->is_owner_utama;
    }

    public function create(Pengguna $pengguna): bool
    {
        return $pengguna->aktif && $pengguna->is_owner_utama;
    }

    public function update(Pengguna $pengguna, Pengguna $target): bool
    {
        return $pengguna->aktif && $pengguna->is_owner_utama;
    }

    public function lihatPin(Pengguna $pengguna, Pengguna $target): bool
    {
        return $pengguna->aktif && $pengguna->is_owner_utama;
    }

    public function toggleAktif(Pengguna $pengguna, Pengguna $target): bool
    {
        return $pengguna->aktif && $pengguna->is_owner_utama;
    }
}
