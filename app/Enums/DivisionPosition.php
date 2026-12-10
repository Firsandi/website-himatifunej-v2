<?php

namespace App\Enums;

enum DivisionPosition: string
{
    case KetuaUmum = 'Ketua Umum';
    case Sekretaris = 'Sekretaris';
    case Bendahara = 'Bendahara';
    case KepalaDivisi = 'Kepala Divisi';
    case KepalaSubdivisi = 'Kepala Subdivisi';
    case Anggota = 'Anggota';
    case Demisioner = 'Demisioner';

    public function label(): string
    {
        return $this->value;
    }

    public function priority(): int
    {
        return match ($this) {
            self::KetuaUmum => 1,
            self::Sekretaris => 2,
            self::Bendahara => 3,
            self::KepalaDivisi => 4,
            self::KepalaSubdivisi => 5,
            self::Anggota => 6,
            self::Demisioner => 7,
        };
    }
}
