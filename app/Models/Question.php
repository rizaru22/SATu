<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Enums\RecordStatus;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_subject_id
 * @property QuestionType $type
 * @property string $prompt
 * @property array<int, array<string, string>>|null $options
 * @property array<string, mixed>|null $answer_key
 * @property array<int, string>|null $accepted_answers
 * @property string $score_weight
 * @property int|null $position
 * @property int|null $copied_from_question_id
 * @property RecordStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ExamSubject $examSubject
 * @property-read Question|null $copiedFrom
 */
#[Fillable([
    'exam_subject_id',
    'type',
    'prompt',
    'options',
    'answer_key',
    'accepted_answers',
    'score_weight',
    'position',
    'copied_from_question_id',
    'status',
])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'options' => 'array',
            'answer_key' => 'array',
            'accepted_answers' => 'array',
            'score_weight' => 'decimal:2',
            'position' => 'integer',
            'status' => RecordStatus::class,
        ];
    }

    /**
     * @return BelongsTo<ExamSubject, $this>
     */
    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function copiedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'copied_from_question_id');
    }

    /**
     * Snapshot payload sent to participant attempts without answer keys.
     *
     * @return array<string, mixed>
     */
    public function toParticipantSnapshot(): array
    {
        return [
            'type' => $this->type->value,
            'prompt' => $this->prompt,
            'options' => $this->options ?? [],
        ];
    }
}
