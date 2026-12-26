<?php

namespace App\Models;

use App\Enums\GradingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $attempt_question_id
 * @property array<string, mixed>|null $answer_payload
 * @property Carbon|null $saved_at
 * @property Carbon|null $submitted_at
 * @property GradingStatus $grading_status
 * @property string|null $score_awarded
 * @property int|null $graded_by
 * @property Carbon|null $graded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AttemptQuestion $attemptQuestion
 * @property-read User|null $grader
 */
#[Fillable([
    'attempt_question_id',
    'answer_payload',
    'saved_at',
    'submitted_at',
    'grading_status',
    'score_awarded',
    'graded_by',
    'graded_at',
])]
class Answer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answer_payload' => 'array',
            'saved_at' => 'datetime',
            'submitted_at' => 'datetime',
            'grading_status' => GradingStatus::class,
            'score_awarded' => 'decimal:2',
            'graded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AttemptQuestion, $this>
     */
    public function attemptQuestion(): BelongsTo
    {
        return $this->belongsTo(AttemptQuestion::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
