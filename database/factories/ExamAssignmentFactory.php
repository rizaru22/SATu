<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ExamAssignment>
 */
class ExamAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'student_id' => Student::factory(),
            'username' => 'peserta_'.Str::lower(Str::random(8)),
            'password' => 'password123',
            'status' => RecordStatus::Active->value,
            'issued_at' => now(),
            'issued_by' => User::factory(),
            'password_changed_at' => null,
            'identity_confirmed_at' => null,
        ];
    }
}
