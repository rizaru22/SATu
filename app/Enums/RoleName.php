<?php

namespace App\Enums;

enum RoleName: string
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Proctor = 'proctor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Teacher => 'Guru Mapel',
            self::Proctor => 'Pengawas',
        };
    }
}
