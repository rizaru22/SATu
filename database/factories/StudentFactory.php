<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'class_id' => SchoolClass::factory(),
            'nisn' => fake()->unique()->numerify('00########'),
            'student_number' => fake()->unique()->numerify('STD-#####'),
            'name' => fake()->name(),
            'external_source' => null,
            'external_id' => null,
            'status' => RecordStatus::Active->value,
        ];
    }
}
