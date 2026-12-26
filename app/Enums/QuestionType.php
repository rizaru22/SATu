<?php

namespace App\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case MultiSelect = 'multi_select';
    case ShortAnswer = 'short_answer';
    case Essay = 'essay';

    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => 'Pilihan Ganda',
            self::MultiSelect => 'Pilihan Ganda Kompleks',
            self::ShortAnswer => 'Isian Singkat',
            self::Essay => 'Uraian / Esai',
        };
    }
}
