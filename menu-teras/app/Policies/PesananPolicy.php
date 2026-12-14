<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\StatusTiket;
use App\Enums\SumberPesanan;
use App\Models\Pengguna;
use App\Models\Pesanan;

class PesananPolicy
{
    public function ubah(?Pengguna $pengguna, Pesanan $pesanan): bool
    {
        if ($this->sudahDitutup($pesanan) || $pesanan->status_bayar !== StatusBayar::BelumBayar) {
            return false;
        }

        if ($pengguna !== null) {
            return $this->kasirAtauOwnerAktif($pengguna);
        }

        return $pesanan->sumber === SumberPesanan::Qr
            && $pesanan->status_bayar === StatusBayar::BelumBayar
            && ! $pesanan->tiket()->where('status', '!=', StatusTiket::Baru->value)->exists();
    }

    public function batal(?Pengguna $pengguna, Pesanan $pesanan): bool
    {
        if ($this->sudahDitutup($pesanan)) {
            return false;
        }

        if ($pengguna !== null) {
            return $this->kasirAtauOwnerAktif($pengguna);
        }

        return $pesanan->sumber === SumberPesanan::Qr
            && $pesanan->status_bayar === StatusBayar::BelumBayar
            && ! $pesanan->tiket()->where('status', '!=', StatusTiket::Baru->value)->exists();
    }

    public function konfirmasi(Pengguna $pengguna, Pesanan $pesanan): bool
    {
        return $pengguna->aktif
            && in_array($pengguna->role, [Role::Kasir, Role::Owner], true)
            && $pesanan->status === StatusPesanan::MenungguBayar
            && $pesanan->status_bayar === StatusBayar::BelumBayar;
    }

    public function bayar(Pengguna $pengguna, Pesanan $pesanan): bool
    {
        return $pengguna->aktif
            && in_array($pengguna->role, [Role::Kasir, Role::Owner], true)
            && $pesanan->status !== StatusPesanan::Dibatalkan
            && $pesanan->status_bayar === StatusBayar::BelumBayar;
    }

    private function kasirAtauOwnerAktif(Pengguna $pengguna): bool
    {
        return $pengguna->aktif
            && in_array($pengguna->role, [Role::Kasir, Role::Owner], true);
    }

    private function sudahDitutup(Pesanan $pesanan): bool
    {
        return in_array($pesanan->status, [StatusPesanan::Dibatalkan, StatusPesanan::Selesai], true);
    }
}
