<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Pengurus = 'pengurus';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Pengurus => 'Pengurus',
            self::External => 'Panitia Eksternal',
        };
    }
}
