<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Models\School;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = 'SUB-'.Str::upper(fake()->unique()->bothify('??##'));

        return [
            'school_id' => School::factory(),
            'code' => $code,
            'name' => fake()->words(2, true),
            'status' => RecordStatus::Active->value,
        ];
    }
}
