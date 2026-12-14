<?php

namespace App\Models;

use App\Enums\StatusLaporanKerusakan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $pelapor_id
 * @property string $fasilitas
 * @property string $deskripsi
 * @property StatusLaporanKerusakan $status
 */
class LaporanKerusakan extends Model
{
    protected $table = 'laporan_kerusakan';

    protected $fillable = [
        'pelapor_id',
        'fasilitas',
        'deskripsi',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusLaporanKerusakan::class,
        ];
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pelapor_id');
    }
}
