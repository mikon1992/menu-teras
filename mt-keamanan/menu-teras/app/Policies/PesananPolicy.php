<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Models\Pengguna;
use App\Models\Pesanan;

class PesananPolicy
{
    public function ubah(?Pengguna $pengguna, Pesanan $pesanan): bool
    {
        return $this->bolehUbahAtauBatal($pengguna, $pesanan);
    }

    public function batal(?Pengguna $pengguna, Pesanan $pesanan): bool
    {
        return $this->bolehUbahAtauBatal($pengguna, $pesanan);
    }

    public function konfirmasi(Pengguna $pengguna, Pesanan $pesanan): bool
    {
        return $pengguna->aktif
            && in_array($pengguna->role, [Role::Kasir, Role::Owner], true)
            && $pesanan->status === StatusPesanan::MenungguKonfirmasi;
    }

    public function bayar(Pengguna $pengguna, Pesanan $pesanan): bool
    {
        return $pengguna->aktif
            && in_array($pengguna->role, [Role::Kasir, Role::Owner], true)
            && $pesanan->status !== StatusPesanan::Dibatalkan;
    }

    private function bolehUbahAtauBatal(?Pengguna $pengguna, Pesanan $pesanan): bool
    {
        if (in_array($pesanan->status, [StatusPesanan::Dibatalkan, StatusPesanan::Selesai], true)) {
            return false;
        }

        if ($pengguna !== null) {
            return $pengguna->aktif
                && in_array($pengguna->role, [Role::Kasir, Role::Owner], true);
        }

        if ($pesanan->created_at === null || now()->greaterThan($pesanan->created_at->copy()->addMinute())) {
            return false;
        }

        return ! $pesanan->tiket()
            ->where('status', '!=', StatusTiket::Baru->value)
            ->exists();
    }
}
