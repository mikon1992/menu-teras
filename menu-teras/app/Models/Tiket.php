<?php

namespace App\Models;

use App\Enums\Stasiun;
use App\Enums\StatusTiket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tiket extends Model
{
    protected $table = 'tiket';

    protected $fillable = [
        'pesanan_id',
        'stasiun',
        'status',
        'waktu_baru',
        'waktu_diterima',
        'waktu_diproses',
        'waktu_siap',
        'waktu_diantar',
    ];

    protected function casts(): array
    {
        return [
            'stasiun' => Stasiun::class,
            'status' => StatusTiket::class,
            'waktu_baru' => 'datetime',
            'waktu_diterima' => 'datetime',
            'waktu_diproses' => 'datetime',
            'waktu_siap' => 'datetime',
            'waktu_diantar' => 'datetime',
        ];
    }

    /** @return BelongsTo<Pesanan, $this> */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    /** @return HasMany<ItemPesanan, $this> */
    public function itemPesanan(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'tiket_id');
    }

    /** @return HasMany<NotifikasiTelegram, $this> */
    public function notifikasiTelegram(): HasMany
    {
        return $this->hasMany(NotifikasiTelegram::class, 'tiket_id');
    }
}
