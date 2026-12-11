<?php

namespace App\Models;

use App\Enums\GrupTelegram;
use App\Enums\StatusKirimTelegram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiTelegram extends Model
{
    protected $table = 'notifikasi_telegram';

    protected $fillable = [
        'grup',
        'tiket_id',
        'pesan',
        'status_kirim',
        'percobaan',
    ];

    protected function casts(): array
    {
        return [
            'grup' => GrupTelegram::class,
            'status_kirim' => StatusKirimTelegram::class,
            'percobaan' => 'integer',
        ];
    }

    /** @return BelongsTo<Tiket, $this> */
    public function tiket(): BelongsTo
    {
        return $this->belongsTo(Tiket::class, 'tiket_id');
    }
}
