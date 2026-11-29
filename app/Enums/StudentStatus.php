<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Aktif = 'Aktif';
    case Lulus = 'Lulus';
    case Cuti = 'Cuti';
    case TidakAktif = 'Tidak Aktif';
}
