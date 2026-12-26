<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_exam_attempt_id
 * @property int|null $source_question_id
 * @property array<string, mixed> $question_snapshot
 * @property int $position
 * @property string $score_weight_snapshot
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudentExamAttempt $attempt
 * @property-read Question|null $sourceQuestion
 * @property-read Answer|null $answer
 */
#[Fillable([
    'student_exam_attempt_id',
    'source_question_id',
    'question_snapshot',
    'position',
    'score_weight_snapshot',
])]
class AttemptQuestion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question_snapshot' => 'array',
            'position' => 'integer',
            'score_weight_snapshot' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<StudentExamAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(StudentExamAttempt::class, 'student_exam_attempt_id');
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function sourceQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'source_question_id');
    }

    /**
     * @return HasOne<Answer, $this>
     */
    public function answer(): HasOne
    {
        return $this->hasOne(Answer::class);
    }
}
