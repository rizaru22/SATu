<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = 'X-'.Str::upper(fake()->unique()->bothify('?##'));

        return [
            'school_id' => School::factory(),
            'code' => $code,
            'name' => 'Kelas '.$code,
            'grade_level' => '10',
            'status' => RecordStatus::Active->value,
        ];
    }
}
