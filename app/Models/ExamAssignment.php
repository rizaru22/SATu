<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Database\Factories\ExamAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property int $student_id
 * @property string $username
 * @property string $password
 * @property RecordStatus $status
 * @property Carbon|null $issued_at
 * @property int|null $issued_by
 * @property Carbon|null $password_changed_at
 * @property Carbon|null $identity_confirmed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Exam $exam
 * @property-read Student $student
 * @property-read User|null $issuer
 */
#[Fillable([
    'exam_id',
    'student_id',
    'username',
    'password',
    'printable_password',
    'status',
    'issued_at',
    'issued_by',
    'password_changed_at',
    'identity_confirmed_at',
])]
#[Hidden(['password', 'printable_password'])]
class ExamAssignment extends Model
{
    /** @use HasFactory<ExamAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => RecordStatus::class,
            'issued_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'identity_confirmed_at' => 'datetime',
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
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * @return HasMany<StudentExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(StudentExamAttempt::class);
    }
}
