<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $exam_room_id
 * @property string $token_hash
 * @property Carbon $starts_at
 * @property Carbon $expires_at
 * @property int $created_by
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ExamRoom $room
 * @property-read User $creator
 */
#[Fillable(['exam_room_id', 'token_hash', 'starts_at', 'expires_at', 'created_by', 'revoked_at'])]
#[Hidden(['token_hash'])]
class RoomToken extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ExamRoom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(ExamRoom::class, 'exam_room_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCurrentlyValid(): bool
    {
        $now = now();

        return $this->revoked_at === null
            && $this->starts_at <= $now
            && $this->expires_at > $now;
    }
}
