<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $pesanan_id
 * @property ?int $tiket_id
 * @property int $menu_item_id
 * @property ?int $varian_id
 * @property string $nama_item
 * @property ?string $nama_varian
 * @property int $jumlah
 * @property int $harga_satuan
 * @property ?string $catatan
 * @property-read MenuItem $menuItem
 */
class ItemPesanan extends Model
{
    protected $table = 'item_pesanan';

    protected $fillable = [
        'pesanan_id',
        'tiket_id',
        'menu_item_id',
        'varian_id',
        'nama_item',
        'nama_varian',
        'jumlah',
        'harga_satuan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'integer',
        ];
    }

    /** @return BelongsTo<Pesanan, $this> */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    /** @return BelongsTo<Tiket, $this> */
    public function tiket(): BelongsTo
    {
        return $this->belongsTo(Tiket::class, 'tiket_id');
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }

    /** @return BelongsTo<VarianMenu, $this> */
    public function varian(): BelongsTo
    {
        return $this->belongsTo(VarianMenu::class, 'varian_id');
    }

    /** @return HasOne<Ulasan, $this> */
    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'item_pesanan_id');
    }
}
