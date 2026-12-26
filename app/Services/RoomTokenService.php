<?php

namespace App\Services;

use App\Enums\ExamEventType;
use App\Models\ExamAssignment;
use App\Models\ExamRoom;
use App\Models\RoomToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoomTokenService
{
    public const TOKEN_VALIDITY_MINUTES = 30;

    public function __construct(public AuditService $audit) {}

    /**
     * Generate a new 5-character room token valid for 30 minutes and revoke older active tokens.
     *
     * @return array{token: RoomToken, plain_token: string}
     */
    public function rotateToken(ExamRoom $room, User $actor): array
    {
        $plainToken = $this->generateFiveCharToken();

        $token = DB::transaction(function () use ($room, $actor, $plainToken): RoomToken {
            RoomToken::query()
                ->where('exam_room_id', $room->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $startsAt = now();

            $created = RoomToken::query()->create([
                'exam_room_id' => $room->id,
                'token_hash' => Hash::make($plainToken),
                'starts_at' => $startsAt,
                'expires_at' => $startsAt->addMinutes(self::TOKEN_VALIDITY_MINUTES),
                'created_by' => $actor->id,
            ]);

            $this->audit->log(
                eventType: ExamEventType::RoomTokenIssued,
                actorUserId: $actor->id,
                metadata: [
                    'exam_room_id' => $room->id,
                    'expires_at' => $created->expires_at->toIso8601String(),
                ],
            );

            return $created;
        });

        return [
            'token' => $token,
            'plain_token' => $plainToken,
        ];
    }

    /**
     * Verify a 5-character token for the given room with rate limiting.
     */
    public function verifyToken(ExamRoom $room, string $inputToken, ExamAssignment $assignment): bool
    {
        $normalized = Str::upper(trim($inputToken));
        $throttleKey = 'room-token:'.$assignment->id.':'.$room->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'roomToken' => "Terlalu banyak percobaan token. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $activeToken = RoomToken::query()
            ->where('exam_room_id', $room->id)
            ->whereNull('revoked_at')
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>', now())
            ->latest('starts_at')
            ->first();

        if ($activeToken === null || ! Hash::check($normalized, $activeToken->token_hash)) {
            RateLimiter::hit($throttleKey, 60);

            $this->audit->log(
                eventType: ExamEventType::RoomTokenInvalid,
                examAssignmentId: $assignment->id,
                metadata: ['exam_room_id' => $room->id],
            );

            throw ValidationException::withMessages([
                'roomToken' => 'Token ruang tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        return true;
    }

    protected function generateFiveCharToken(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $token = '';

        for ($i = 0; $i < 5; $i++) {
            $token .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $token;
    }
}
