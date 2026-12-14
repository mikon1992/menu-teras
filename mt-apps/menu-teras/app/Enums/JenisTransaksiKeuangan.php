<?php

namespace App\Enums;

enum JenisTransaksiKeuangan: string
{
    case Pengeluaran = 'pengeluaran';
    case Hpp = 'hpp';
    case Modal = 'modal';
    case Prive = 'prive';
}
