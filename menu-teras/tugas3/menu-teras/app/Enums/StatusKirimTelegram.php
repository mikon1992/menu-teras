<?php

namespace App\Enums;

enum StatusKirimTelegram: string
{
    case Pending = 'pending';
    case Terkirim = 'terkirim';
    case Gagal = 'gagal';
}
