<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meja extends Model
{
    protected $table = 'meja';

    protected $fillable = [
        'nomor',
        'kode_qr',
    ];

    /** @return HasMany<Pesanan, $this> */
    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'meja_id');
    }

    public function urlQr(): string
    {
        return rtrim((string) config('app.url'), '/').'/?meja='.$this->kode_qr;
    }
}
