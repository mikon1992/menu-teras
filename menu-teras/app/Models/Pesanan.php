<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use App\Enums\StatusBayar;
use App\Enums\StatusPesanan;
use App\Enums\SumberPesanan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nomor_pesanan
 * @property int $meja_id
 * @property string $nama_pemesan
 * @property SumberPesanan $sumber
 * @property StatusPesanan $status
 * @property StatusBayar $status_bayar
 * @property ?MetodeBayar $metode_bayar
 * @property int $total
 * @property ?int $sesi_kas_id
 * @property ?int $dibuat_oleh
 * @property ?string $alasan_batal
 * @property bool $is_uji
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 */
class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'nomor_pesanan',
        'meja_id',
        'nama_pemesan',
        'sumber',
        'status',
        'status_bayar',
        'metode_bayar',
        'total',
        'sesi_kas_id',
        'dibuat_oleh',
        'alasan_batal',
        'is_uji',
    ];

    protected function casts(): array
    {
        return [
            'sumber' => SumberPesanan::class,
            'status' => StatusPesanan::class,
            'status_bayar' => StatusBayar::class,
            'metode_bayar' => MetodeBayar::class,
            'total' => 'integer',
            'is_uji' => 'boolean',
        ];
    }

    /** @return BelongsTo<Meja, $this> */
    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class, 'meja_id');
    }

    /** @return BelongsTo<SesiKas, $this> */
    public function sesiKas(): BelongsTo
    {
        return $this->belongsTo(SesiKas::class, 'sesi_kas_id');
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    /** @return HasMany<Tiket, $this> */
    public function tiket(): HasMany
    {
        return $this->hasMany(Tiket::class, 'pesanan_id');
    }

    /** @return HasMany<ItemPesanan, $this> */
    public function itemPesanan(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'pesanan_id');
    }

    /** @return HasMany<BuktiTransfer, $this> */
    public function buktiTransfer(): HasMany
    {
        return $this->hasMany(BuktiTransfer::class, 'pesanan_id');
    }

    /** @return HasMany<MutasiStok, $this> */
    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'pesanan_id');
    }
}
