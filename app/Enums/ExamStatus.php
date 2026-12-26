<?php

namespace App\Enums;

enum ExamStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Active = 'active';
    case Inactive = 'inactive';
    case Closed = 'closed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Terjadwal',
            self::Active => 'Berlangsung',
            self::Inactive => 'Nonaktif',
            self::Closed => 'Ditutup',
            self::Archived => 'Arsip',
        };
    }
}
