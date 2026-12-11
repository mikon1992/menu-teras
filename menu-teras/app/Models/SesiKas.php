<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $kasir_id
 * @property int $modal_awal
 * @property ?int $uang_fisik
 * @property ?int $selisih
 * @property CarbonImmutable $waktu_buka
 * @property ?CarbonImmutable $waktu_tutup
 * @property bool $is_uji
 */
class SesiKas extends Model
{
    protected $table = 'sesi_kas';

    protected $fillable = [
        'kasir_id',
        'modal_awal',
        'uang_fisik',
        'selisih',
        'waktu_buka',
        'waktu_tutup',
        'is_uji',
    ];

    protected function casts(): array
    {
        return [
            'modal_awal' => 'integer',
            'uang_fisik' => 'integer',
            'selisih' => 'integer',
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'is_uji' => 'boolean',
        ];
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    /** @return HasMany<Pesanan, $this> */
    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'sesi_kas_id');
    }

    /** @return HasMany<TransaksiKeuangan, $this> */
    public function transaksiKeuangan(): HasMany
    {
        return $this->hasMany(TransaksiKeuangan::class, 'sesi_kas_id');
    }
}
