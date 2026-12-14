<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama
 * @property string $satuan
 * @property string $stok
 * @property string $stok_minimum
 * @property int $harga_satuan
 */
class Bahan extends Model
{
    protected $table = 'bahan';

    protected $fillable = [
        'nama',
        'satuan',
        'stok',
        'stok_minimum',
        'harga_satuan',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'decimal:3',
            'stok_minimum' => 'decimal:3',
            'harga_satuan' => 'integer',
        ];
    }

    /** @return HasMany<Resep, $this> */
    public function resep(): HasMany
    {
        return $this->hasMany(Resep::class, 'bahan_id');
    }

    /** @return BelongsToMany<MenuItem, $this> */
    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'resep', 'bahan_id', 'menu_item_id')
            ->withPivot('jumlah_pakai');
    }

    /** @return HasMany<MutasiStok, $this> */
    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'bahan_id');
    }
}
