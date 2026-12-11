<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $penyewa
 * @property string $unit
 * @property CarbonImmutable $tanggal_mulai
 * @property CarbonImmutable $tanggal_selesai
 * @property int $tarif
 * @property int $dicatat_oleh
 */
class SewaTempat extends Model
{
    protected $table = 'sewa_tempat';

    protected $fillable = [
        'penyewa',
        'unit',
        'tanggal_mulai',
        'tanggal_selesai',
        'tarif',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tarif' => 'integer',
        ];
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }
}
