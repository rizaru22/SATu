<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $class_id
 * @property string|null $nisn
 * @property string|null $student_number
 * @property string $name
 * @property string|null $external_source
 * @property string|null $external_id
 * @property RecordStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read School $school
 * @property-read SchoolClass|null $schoolClass
 * @property-read RoomStudentAssignment|null $activeRoomAssignment
 */
#[Fillable(['school_id', 'class_id', 'nisn', 'student_number', 'name', 'external_source', 'external_id', 'status'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RecordStatus::class,
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return HasMany<ExamAssignment, $this>
     */
    public function examAssignments(): HasMany
    {
        return $this->hasMany(ExamAssignment::class);
    }

    /**
     * @return HasMany<RoomStudentAssignment, $this>
     */
    public function roomAssignments(): HasMany
    {
        return $this->hasMany(RoomStudentAssignment::class);
    }

    /**
     * @return HasOne<RoomStudentAssignment, $this>
     */
    public function activeRoomAssignment(): HasOne
    {
        return $this->hasOne(RoomStudentAssignment::class)->whereNull('ends_at')->latestOfMany('starts_at');
    }
}
