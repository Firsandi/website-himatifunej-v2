<?php

namespace App\Enums;

enum ProkerAssignmentStatus: string
{
    case Diajukan = 'diajukan';
    case Ditetapkan = 'ditetapkan';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu ACC BPH',
            self::Ditetapkan => 'Ditetapkan',
            self::Ditolak => 'Ditolak',
        };
    }
}
