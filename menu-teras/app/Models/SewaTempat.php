<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
