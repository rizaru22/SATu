<?php

namespace App\Models;

use App\Enums\ExamEventType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $student_exam_attempt_id
 * @property int|null $exam_assignment_id
 * @property int|null $actor_user_id
 * @property ExamEventType $event_type
 * @property Carbon $occurred_at
 * @property array<string, mixed>|null $metadata
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudentExamAttempt|null $attempt
 * @property-read ExamAssignment|null $examAssignment
 * @property-read User|null $actor
 */
#[Fillable([
    'student_exam_attempt_id',
    'exam_assignment_id',
    'actor_user_id',
    'event_type',
    'occurred_at',
    'metadata',
    'reason',
])]
class ExamSessionEvent extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => ExamEventType::class,
            'occurred_at' => 'datetime',
            'metadata' => 'array',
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
     * @return BelongsTo<ExamAssignment, $this>
     */
    public function examAssignment(): BelongsTo
    {
        return $this->belongsTo(ExamAssignment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
