<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Proctor = 'proctor';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin Pusat',
            self::Admin => 'Administrator Sekolah',
            self::Teacher => 'Guru Mapel',
            self::Proctor => 'Pengawas',
        };
    }
}
