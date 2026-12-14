<?php

namespace App\Enums;

enum StatusTiket: string
{
    case Baru = 'baru';
    case Diterima = 'diterima';
    case Diproses = 'diproses';
    case Siap = 'siap';
    case Diantar = 'diantar';
}
