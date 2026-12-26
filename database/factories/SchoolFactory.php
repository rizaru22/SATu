<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'SCH-'.Str::upper(fake()->unique()->bothify('###??')),
            'name' => 'SMA '.fake()->company(),
            'timezone' => 'Asia/Jakarta',
            'status' => RecordStatus::Active->value,
        ];
    }
}
