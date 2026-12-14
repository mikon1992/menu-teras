<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $menu_item_id
 * @property string $nama
 * @property int $tambahan_harga
 */
class VarianMenu extends Model
{
    protected $table = 'varian_menu';

    protected $fillable = [
        'menu_item_id',
        'nama',
        'tambahan_harga',
    ];

    protected function casts(): array
    {
        return [
            'tambahan_harga' => 'integer',
        ];
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }

    /** @return HasMany<ItemPesanan, $this> */
    public function itemPesanan(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'varian_id');
    }
}
