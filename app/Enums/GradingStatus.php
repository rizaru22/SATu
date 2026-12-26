<?php

namespace App\Enums;

enum GradingStatus: string
{
    case Pending = 'pending';
    case AutoGraded = 'auto_graded';
    case ManualGraded = 'manual_graded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Penilaian',
            self::AutoGraded => 'Dinilai Otomatis',
            self::ManualGraded => 'Dinilai Manual',
        };
    }
}
