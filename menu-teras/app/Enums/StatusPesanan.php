<?php

namespace App\Enums;

enum StatusPesanan: string
{
    case MenungguBayar = 'menunggu_bayar';
    case Dikonfirmasi = 'dikonfirmasi';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public const MenungguKonfirmasi = self::MenungguBayar;
}
