<?php

namespace App\Models;

use App\Enums\JenisTransaksiKeuangan;
use App\Enums\SumberDana;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property JenisTransaksiKeuangan $jenis
 * @property SumberDana $sumber_dana
 * @property int $jumlah
 * @property string $keterangan
 * @property ?int $sesi_kas_id
 * @property int $dicatat_oleh
 * @property bool $is_uji
 * @property ?CarbonImmutable $dibatalkan_pada
 * @property ?string $alasan_void
 */
class TransaksiKeuangan extends Model
{
    protected $table = 'transaksi_keuangan';

    protected $fillable = [
        'jenis',
        'sumber_dana',
        'jumlah',
        'keterangan',
        'sesi_kas_id',
        'dicatat_oleh',
        'is_uji',
        'dibatalkan_pada',
        'alasan_void',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisTransaksiKeuangan::class,
            'sumber_dana' => SumberDana::class,
            'jumlah' => 'integer',
            'is_uji' => 'boolean',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<SesiKas, $this> */
    public function sesiKas(): BelongsTo
    {
        return $this->belongsTo(SesiKas::class, 'sesi_kas_id');
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }
}
