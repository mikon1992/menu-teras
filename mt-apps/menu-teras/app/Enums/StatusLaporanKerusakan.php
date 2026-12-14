<?php

namespace App\Enums;

enum StatusLaporanKerusakan: string
{
    case Baru = 'baru';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
}
