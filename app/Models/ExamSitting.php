<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Database\Factories\ExamSittingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_id
 * @property string $code
 * @property string $name
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property RecordStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Exam $exam
 */
#[Fillable(['exam_id', 'code', 'name', 'starts_at', 'ends_at', 'status'])]
class ExamSitting extends Model
{
    /** @use HasFactory<ExamSittingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => RecordStatus::class,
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
     * @return HasMany<ExamRoom, $this>
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(ExamRoom::class);
    }
}
