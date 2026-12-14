<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
    ];

    public static function nilai(string $kunci, ?string $default = null): ?string
    {
        return self::query()->where('kunci', $kunci)->value('nilai') ?? $default;
    }

    public static function wajibBayarDulu(): bool
    {
        return (bool) (int) self::nilai('wajib_bayar_dulu', '1');
    }
}
