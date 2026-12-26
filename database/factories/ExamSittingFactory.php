<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Models\Exam;
use App\Models\ExamSitting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ExamSitting>
 */
class ExamSittingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'code' => 'SESI-'.Str::upper(fake()->unique()->bothify('?##')),
            'name' => 'Sesi '.fake()->numberBetween(1, 3),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(4),
            'status' => RecordStatus::Active->value,
        ];
    }
}
