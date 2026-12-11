<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Kasir = 'kasir';
    case Bukti = 'bukti';
    case Barista = 'barista';
    case Kitchen = 'kitchen';
    case Pramusaji = 'pramusaji';
    case Pegawai = 'pegawai';
    case Ob = 'ob';
    case Villa = 'villa';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Kasir => 'Kasir',
            self::Bukti => 'HP Kasir (Bukti)',
            self::Barista => 'Barista',
            self::Kitchen => 'Kitchen',
            self::Pramusaji => 'Pramusaji',
            self::Pegawai => 'Pegawai',
            self::Ob => 'OB',
            self::Villa => 'Villa',
        };
    }

    public function ruteBeranda(): string
    {
        return match ($this) {
            self::Kasir => 'pos.index',
            self::Barista, self::Kitchen => 'dapur.index',
            self::Pramusaji => 'antar.index',
            self::Bukti => 'bukti.index',
            self::Owner => 'owner.dashboard',
            self::Pegawai, self::Ob, self::Villa => 'checklist.index',
        };
    }
}
