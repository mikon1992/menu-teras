<?php

namespace App\Models;

use App\Enums\JenisMutasiStok;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    protected $fillable = [
        'bahan_id',
        'jenis',
        'jumlah',
        'pesanan_id',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisMutasiStok::class,
            'jumlah' => 'decimal:3',
        ];
    }

    /** @return BelongsTo<Bahan, $this> */
    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'bahan_id');
    }

    /** @return BelongsTo<Pesanan, $this> */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }
}
