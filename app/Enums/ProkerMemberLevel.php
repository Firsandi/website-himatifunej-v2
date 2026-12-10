<?php

namespace App\Enums;

enum ProkerMemberLevel: string
{
    case BphProker = 'bph_proker';
    case Co = 'co';
    case Anggota = 'anggota';

    public function label(): string
    {
        return match ($this) {
            self::BphProker => 'BPH Proker',
            self::Co => 'CO Divisi',
            self::Anggota => 'Anggota',
        };
    }
}
