<?php

namespace Database\Factories;

use App\Enums\ExamStatus;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSubject>
 */
class ExamSubjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'subject_id' => Subject::factory(),
            'teacher_id' => User::factory(),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(4),
            'duration_minutes' => 60,
            'status' => ExamStatus::Active->value,
            'results_published_at' => null,
            'published_by' => null,
        ];
    }
}
