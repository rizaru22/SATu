<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Enums\RecordStatus;
use App\Models\ExamSubject;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_subject_id' => ExamSubject::factory(),
            'type' => QuestionType::MultipleChoice->value,
            'prompt' => fake()->sentence(8).'?',
            'options' => [
                ['key' => 'A', 'label' => 'Pilihan A'],
                ['key' => 'B', 'label' => 'Pilihan B'],
                ['key' => 'C', 'label' => 'Pilihan C'],
                ['key' => 'D', 'label' => 'Pilihan D'],
            ],
            'answer_key' => ['key' => 'A'],
            'accepted_answers' => null,
            'score_weight' => '10.00',
            'position' => 1,
            'copied_from_question_id' => null,
            'status' => RecordStatus::Active->value,
        ];
    }
}
