<?php

namespace App\Models;

use App\Enums\FrekuensiTugas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $judul
 * @property FrekuensiTugas $frekuensi
 * @property string $role_target
 */
class Tugas extends Model
{
    protected $table = 'tugas';

    protected $fillable = [
        'judul',
        'frekuensi',
        'role_target',
    ];

    protected function casts(): array
    {
        return [
            'frekuensi' => FrekuensiTugas::class,
        ];
    }

    /** @return HasMany<IsianTugas, $this> */
    public function isianTugas(): HasMany
    {
        return $this->hasMany(IsianTugas::class, 'tugas_id');
    }
}
