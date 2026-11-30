<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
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

    // PIN selalu disimpan terenkripsi (Crypt::encryptString)
    public function setPinAttribute($value): void
    {
        $this->attributes['pin_terenkripsi'] = $value !== null
            ? Crypt::encryptString($value)
            : null;
    }

    // Saat dibaca, kembalikan PIN asli (plaintext)
    public function getPinAttribute()
    {
        return isset($this->attributes['pin_terenkripsi'])
            ? Crypt::decryptString($this->attributes['pin_terenkripsi'])
            : null;
    }
}