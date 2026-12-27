<?php

namespace App\Models;

use App\Enums\ExamStatus;
use Database\Factories\ExamSubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property int $subject_id
 * @property int|null $teacher_id
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property int $duration_minutes
 * @property ExamStatus $status
 * @property Carbon|null $results_published_at
 * @property int|null $published_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Exam $exam
 * @property-read Subject $subject
 * @property-read User|null $teacher
 * @property-read User|null $publisher
 */
#[Fillable([
    'exam_id',
    'subject_id',
    'teacher_id',
    'starts_at',
    'ends_at',
    'duration_minutes',
    'shuffle_questions',
    'shuffle_options',
    'status',
    'results_published_at',
    'published_by',
])]
class ExamSubject extends Model
{
    /** @use HasFactory<ExamSubjectFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_minutes' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'status' => ExamStatus::class,
            'results_published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return BelongsToMany<SchoolClass, $this>
     */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'exam_class_subjects', 'exam_subject_id', 'class_id')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /**
     * @return HasMany<StudentExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(StudentExamAttempt::class);
    }

    public function resultsPublished(): bool
    {
        return $this->results_published_at !== null;
    }
}
