<?php

namespace App\Enums;

enum JenisMutasiStok: string
{
    case Masuk = 'masuk';
    case KeluarPesanan = 'keluar_pesanan';
    case KembaliBatal = 'kembali_batal';
    case Koreksi = 'koreksi';
}
