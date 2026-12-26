<?php

namespace App\Models;

use App\Enums\AttemptStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_assignment_id
 * @property int $exam_subject_id
 * @property int|null $room_student_assignment_id
 * @property Carbon|null $started_at
 * @property Carbon|null $deadline_at
 * @property Carbon|null $submitted_at
 * @property Carbon|null $closed_at
 * @property int $tab_switch_count
 * @property AttemptStatus $status
 * @property string|null $score_total
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ExamAssignment $examAssignment
 * @property-read ExamSubject $examSubject
 * @property-read RoomStudentAssignment|null $roomPlacement
 * @property-read Collection<int, AttemptQuestion> $attemptQuestions
 */
#[Fillable([
    'exam_assignment_id',
    'exam_subject_id',
    'room_student_assignment_id',
    'started_at',
    'deadline_at',
    'submitted_at',
    'closed_at',
    'tab_switch_count',
    'status',
    'score_total',
])]
class StudentExamAttempt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'closed_at' => 'datetime',
            'tab_switch_count' => 'integer',
            'status' => AttemptStatus::class,
            'score_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<ExamAssignment, $this>
     */
    public function examAssignment(): BelongsTo
    {
        return $this->belongsTo(ExamAssignment::class);
    }

    /**
     * @return BelongsTo<ExamSubject, $this>
     */
    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    /**
     * @return BelongsTo<RoomStudentAssignment, $this>
     */
    public function roomPlacement(): BelongsTo
    {
        return $this->belongsTo(RoomStudentAssignment::class, 'room_student_assignment_id');
    }

    /**
     * @return HasMany<AttemptQuestion, $this>
     */
    public function attemptQuestions(): HasMany
    {
        return $this->hasMany(AttemptQuestion::class)->orderBy('position');
    }

    /**
     * @return HasMany<ExamSessionEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ExamSessionEvent::class)->orderByDesc('occurred_at');
    }

    public function isEditable(): bool
    {
        return $this->status === AttemptStatus::InProgress
            && ($this->deadline_at === null || $this->deadline_at->isFuture());
    }
}
