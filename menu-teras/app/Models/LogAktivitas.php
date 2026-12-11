<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    public $timestamps = false;

    protected $fillable = [
        'pengguna_id',
        'aksi',
        'entitas',
        'entitas_id',
        'detail',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'entitas_id' => 'integer',
            'detail' => 'array',
            'waktu' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): bool {
            throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(function (): bool {
            throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat dihapus.');
        });
    }

    public function update(array $attributes = [], array $options = []): bool
    {
        throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat diubah.');
    }

    public function delete(): ?bool
    {
        throw new LogicException('Log aktivitas bersifat append-only dan tidak dapat dihapus.');
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
