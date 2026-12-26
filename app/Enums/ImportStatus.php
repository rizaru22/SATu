<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Pending = 'pending';
    case Validated = 'validated';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Validated => 'Siap Impor',
            self::Completed => 'Selesai',
            self::Failed => 'Gagal',
        };
    }
}
