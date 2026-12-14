<?php

namespace App\Enums;

enum FrekuensiTugas: string
{
    case Harian = 'harian';
    case Pekanan = 'pekanan';
    case Bulanan = 'bulanan';
    case PerSewa = 'per_sewa';
    case Adhoc = 'adhoc';
}
