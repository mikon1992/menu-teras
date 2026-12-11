<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $item_pesanan_id
 * @property int $rating
 * @property ?string $komentar
 * @property-read ItemPesanan $itemPesanan
 */
class Ulasan extends Model
{
    protected $table = 'ulasan';

    protected $fillable = [
        'item_pesanan_id',
        'rating',
        'komentar',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /** @return BelongsTo<ItemPesanan, $this> */
    public function itemPesanan(): BelongsTo
    {
        return $this->belongsTo(ItemPesanan::class, 'item_pesanan_id');
    }
}
