<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tugas_id
 * @property int $pegawai_id
 * @property CarbonImmutable $tanggal
 * @property bool $selesai
 */
class IsianTugas extends Model
{
    protected $table = 'isian_tugas';

    protected $fillable = [
        'tugas_id',
        'pegawai_id',
        'tanggal',
        'selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'selesai' => 'boolean',
        ];
    }

    /** @return BelongsTo<Tugas, $this> */
    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class, 'tugas_id');
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pegawai_id');
    }
}
