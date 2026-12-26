<?php

namespace Database\Factories;

use App\Enums\ExamStatus;
use App\Models\Exam;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'code' => 'EXM-'.Str::upper(fake()->unique()->bothify('####??')),
            'title' => 'Sumatif Akhir Semester '.fake()->year(),
            'academic_year' => '2026/2027',
            'period' => 'Ganjil',
            'tab_switch_limit' => 2,
            'status' => ExamStatus::Active->value,
            'created_by' => User::factory(),
        ];
    }
}
