<?php

namespace Database\Factories;

use App\Models\ExamRoom;
use App\Models\ExamSitting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ExamRoom>
 */
class ExamRoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_sitting_id' => ExamSitting::factory(),
            'code' => 'R-'.Str::upper(fake()->unique()->bothify('?##')),
            'name' => 'Ruang Lab '.fake()->numberBetween(1, 10),
            'capacity' => 30,
            'proctor_id' => User::factory(),
        ];
    }
}
