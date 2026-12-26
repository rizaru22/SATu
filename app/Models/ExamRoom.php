<?php

namespace App\Models;

use Database\Factories\ExamRoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_sitting_id
 * @property string $code
 * @property string $name
 * @property int|null $capacity
 * @property int|null $proctor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ExamSitting $sitting
 * @property-read User|null $proctor
 */
#[Fillable(['exam_sitting_id', 'code', 'name', 'capacity', 'proctor_id'])]
class ExamRoom extends Model
{
    /** @use HasFactory<ExamRoomFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ExamSitting, $this>
     */
    public function sitting(): BelongsTo
    {
        return $this->belongsTo(ExamSitting::class, 'exam_sitting_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proctor_id');
    }

    /**
     * @return HasMany<RoomToken, $this>
     */
    public function tokens(): HasMany
    {
        return $this->hasMany(RoomToken::class);
    }

    /**
     * @return HasMany<RoomStudentAssignment, $this>
     */
    public function studentAssignments(): HasMany
    {
        return $this->hasMany(RoomStudentAssignment::class);
    }
}
