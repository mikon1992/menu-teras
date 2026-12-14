<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Crypt;

/**
 * @property int $id
 * @property string $nama
 * @property string $username
 * @property Role $role
 * @property string $pin_terenkripsi
 * @property ?string $pin
 * @property bool $is_owner_utama
 * @property bool $akses_villa
 * @property bool $aktif
 */
class Pengguna extends Authenticatable
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $table = 'pengguna';

    protected $fillable = [
        'nama', 'username', 'role', 'pin',
        'is_owner_utama', 'akses_villa', 'aktif',
    ];

    protected $hidden = ['pin_terenkripsi', 'pin'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'is_owner_utama' => 'boolean',
            'akses_villa' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function setUsernameAttribute(?string $value): void
    {
        $this->attributes['username'] = $value !== null
            ? mb_strtolower(trim($value))
            : null;
    }

    // PIN selalu disimpan terenkripsi (Crypt::encryptString)
    public function setPinAttribute(?string $value): void
    {
        $this->attributes['pin_terenkripsi'] = $value !== null
            ? Crypt::encryptString($value)
            : null;
    }

    // Saat dibaca, kembalikan PIN asli (plaintext)
    public function getPinAttribute(): ?string
    {
        return isset($this->attributes['pin_terenkripsi'])
            ? Crypt::decryptString($this->attributes['pin_terenkripsi'])
            : null;
    }

    /** @return HasMany<SesiKas, $this> */
    public function sesiKas(): HasMany
    {
        return $this->hasMany(SesiKas::class, 'kasir_id');
    }

    /** @return HasMany<Pesanan, $this> */
    public function pesananDibuat(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'dibuat_oleh');
    }

    /** @return HasMany<BuktiTransfer, $this> */
    public function buktiTransferDiunggah(): HasMany
    {
        return $this->hasMany(BuktiTransfer::class, 'diunggah_oleh');
    }

    /** @return HasMany<TransaksiKeuangan, $this> */
    public function transaksiKeuangan(): HasMany
    {
        return $this->hasMany(TransaksiKeuangan::class, 'dicatat_oleh');
    }

    /** @return HasMany<IsianTugas, $this> */
    public function isianTugas(): HasMany
    {
        return $this->hasMany(IsianTugas::class, 'pegawai_id');
    }

    /** @return HasMany<LaporanKerusakan, $this> */
    public function laporanKerusakan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'pelapor_id');
    }

    /** @return HasMany<SewaTempat, $this> */
    public function sewaTempatDicatat(): HasMany
    {
        return $this->hasMany(SewaTempat::class, 'dicatat_oleh');
    }

    /** @return HasMany<LogAktivitas, $this> */
    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'pengguna_id');
    }
}
