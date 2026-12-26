<?php

namespace App\Enums;

enum AttemptStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Locked = 'locked';
    case Submitted = 'submitted';
    case TimedOut = 'timed_out';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Belum Mulai',
            self::InProgress => 'Sedang Mengerjakan',
            self::Locked => 'Terkunci',
            self::Submitted => 'Terkumpul',
            self::TimedOut => 'Waktu Habis',
            self::Graded => 'Dinilai',
        };
    }
}
