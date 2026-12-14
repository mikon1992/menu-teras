<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Pengguna;
use App\Services\LogService;
use Illuminate\Console\Command;

class BuatOwnerCommand extends Command
{
    protected $signature = 'teras:buat-owner';

    protected $description = 'Buat akun Owner Utama baru (untuk produksi)';

    public function handle(): int
    {
        $username = mb_strtolower(trim((string) $this->ask('Username')));
        $pin = (string) $this->secret('PIN');

        if (! preg_match('/^[a-z0-9._-]{1,100}$/', $username)) {
            $this->error('Username hanya boleh huruf kecil, angka, titik, tanda hubung, atau garis bawah.');

            return self::FAILURE;
        }

        if (! preg_match('/^\d{6,12}$/', $pin)) {
            $this->error('PIN minimal 6 digit angka dan maksimal 12 digit.');

            return self::FAILURE;
        }

        if (Pengguna::where('username', $username)->exists()) {
            $this->error('Username sudah digunakan.');

            return self::FAILURE;
        }

        $pengguna = Pengguna::create([
            'nama' => ucwords(str_replace(['.', '-', '_'], ' ', $username)),
            'username' => $username,
            'role' => Role::Owner,
            'pin' => $pin,
            'is_owner_utama' => true,
            'akses_villa' => true,
            'aktif' => true,
        ]);

        LogService::catat(
            aksi: 'tambah_owner_utama',
            entitas: 'pengguna',
            entitasId: $pengguna->id,
            detail: ['username' => $pengguna->username],
        );

        $this->info("Owner Utama \"{$username}\" berhasil dibuat.");
        $this->line('PIN tidak ditampilkan. Simpan PIN ini di tempat yang aman.');

        return self::SUCCESS;
    }
}
