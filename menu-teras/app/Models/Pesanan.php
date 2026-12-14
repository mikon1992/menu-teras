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
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $nomor_pesanan
 * @property ?int $meja_id
 * @property string $nama_pemesan
 * @property SumberPesanan $sumber
 * @property StatusPesanan $status
 * @property StatusBayar $status_bayar
 * @property ?MetodeBayar $metode_bayar
 * @property int $total
 * @property ?int $uang_diterima
 * @property ?int $kembalian
 * @property int $versi
 * @property string $token_publik
 * @property string $kode_pendek
 * @property ?CarbonImmutable $dibayar_pada
 * @property ?int $dibayar_oleh
 * @property ?int $dibuat_oleh
 * @property ?string $alasan_batal
 * @property bool $is_uji
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 */
class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected static function booted(): void
    {
        static::creating(function (self $pesanan): void {
            $pesanan->token_publik ??= self::buatTokenPublikUnik();
            $pesanan->kode_pendek ??= self::buatKodePendekUnik();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'token_publik';
    }

    protected $fillable = [
        'nomor_pesanan',
        'meja_id',
        'nama_pemesan',
        'sumber',
        'status',
        'status_bayar',
        'metode_bayar',
        'total',
        'uang_diterima',
        'kembalian',
        'versi',
        'token_publik',
        'kode_pendek',
        'dibayar_pada',
        'dibayar_oleh',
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
            'uang_diterima' => 'integer',
            'kembalian' => 'integer',
            'versi' => 'integer',
            'dibayar_pada' => 'immutable_datetime',
            'is_uji' => 'boolean',
        ];
    }

    /** @return BelongsTo<Meja, $this> */
    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class, 'meja_id');
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function dibayarOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibayar_oleh');
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public static function buatTokenPublikUnik(): string
    {
        do {
            $token = Str::random(32);
        } while (self::query()->where('token_publik', $token)->exists());

        return $token;
    }

    public static function buatKodePendekUnik(): string
    {
        $alfabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        do {
            $kode = '';
            for ($i = 0; $i < 6; $i++) {
                $kode .= $alfabet[random_int(0, strlen($alfabet) - 1)];
            }
        } while (self::query()->where('kode_pendek', $kode)->exists());

        return $kode;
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
