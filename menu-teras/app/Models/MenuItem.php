<?php

namespace App\Models;

use App\Enums\Stasiun;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $kategori_id
 * @property string $nama
 * @property string|null $deskripsi
 * @property string|null $foto_path
 * @property int $harga
 * @property int $urutan
 * @property Stasiun $stasiun
 * @property bool $sold_out
 * @property bool $aktif
 */
class MenuItem extends Model
{
    protected $table = 'menu_item';

    protected $fillable = [
        'kategori_id',
        'nama',
        'deskripsi',
        'foto_path',
        'harga',
        'urutan',
        'stasiun',
        'sold_out',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'urutan' => 'integer',
            'stasiun' => Stasiun::class,
            'sold_out' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function fotoUrl(): ?string
    {
        if (blank($this->foto_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->foto_path);
    }

    /** @return BelongsTo<KategoriMenu, $this> */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'kategori_id');
    }

    /** @return HasMany<VarianMenu, $this> */
    public function varian(): HasMany
    {
        return $this->hasMany(VarianMenu::class, 'menu_item_id');
    }

    /** @return HasMany<ItemPesanan, $this> */
    public function itemPesanan(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'menu_item_id');
    }

    /** @return HasMany<Resep, $this> */
    public function resep(): HasMany
    {
        return $this->hasMany(Resep::class, 'menu_item_id');
    }

    /** @return BelongsToMany<Bahan, $this> */
    public function bahan(): BelongsToMany
    {
        return $this->belongsToMany(Bahan::class, 'resep', 'menu_item_id', 'bahan_id')
            ->withPivot('jumlah_pakai');
    }
}