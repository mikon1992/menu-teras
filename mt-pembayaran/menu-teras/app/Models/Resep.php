<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $menu_item_id
 * @property int $bahan_id
 * @property string $jumlah_pakai
 */
class Resep extends Model
{
    protected $table = 'resep';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'menu_item_id',
        'bahan_id',
        'jumlah_pakai',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pakai' => 'decimal:3',
        ];
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }

    /** @return BelongsTo<Bahan, $this> */
    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'bahan_id');
    }
}
