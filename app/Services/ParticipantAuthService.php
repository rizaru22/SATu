<?php

namespace App\Services;

use App\Enums\ExamEventType;
use App\Enums\ExamStatus;
use App\Enums\RecordStatus;
use App\Models\ExamAssignment;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParticipantAuthService
{
    public const SESSION_KEY = 'satu.participant_assignment_id';

    public function __construct(public AuditService $audit) {}

    /**
     * Authenticate participant against a specific exam code, username, and password.
     */
    public function authenticate(string $examCode, string $username, string $password, string $ip): ExamAssignment
    {
        $normalizedCode = Str::upper(trim($examCode));
        $normalizedUsername = trim($username);
        $throttleKey = 'participant-login:'.Str::lower($normalizedCode.'|'.$normalizedUsername).'|'.$ip;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $assignment = ExamAssignment::query()
            ->with(['exam', 'student'])
            ->where('username', $normalizedUsername)
            ->whereHas('exam', function ($query) use ($normalizedCode): void {
                $query->whereRaw('UPPER(code) = ?', [$normalizedCode])
                    ->whereIn('status', [ExamStatus::Published->value, ExamStatus::Active->value]);
            })
            ->first();

        if (
            $assignment === null
            || $assignment->status !== RecordStatus::Active
            || $assignment->student->status !== RecordStatus::Active
            || ! Hash::check($password, $assignment->password)
        ) {
            RateLimiter::hit($throttleKey, 60);

            $this->audit->log(
                eventType: ExamEventType::ParticipantLoginFailed,
                examAssignmentId: $assignment?->id,
                metadata: [
                    'exam_code' => $normalizedCode,
                    'username' => $normalizedUsername,
                    'ip' => $ip,
                ],
            );

            throw ValidationException::withMessages([
                'username' => 'Kode ujian, username, atau password tidak valid.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        session()->put(self::SESSION_KEY, $assignment->id);
        session()->regenerate();

        $this->audit->log(
            eventType: ExamEventType::ParticipantLoginSuccess,
            examAssignmentId: $assignment->id,
            metadata: ['ip' => $ip],
        );

        return $assignment;
    }

    public function currentAssignment(): ?ExamAssignment
    {
        $assignmentId = session()->get(self::SESSION_KEY);

        if (! is_int($assignmentId) && ! ctype_digit((string) $assignmentId)) {
            return null;
        }

        $assignment = ExamAssignment::query()
            ->with(['exam.school', 'student.schoolClass', 'student.activeRoomAssignment.room.sitting'])
            ->find((int) $assignmentId);

        if ($assignment === null || $assignment->status !== RecordStatus::Active) {
            session()->forget(self::SESSION_KEY);

            return null;
        }

        return $assignment;
    }

    public function confirmIdentity(ExamAssignment $assignment): ExamAssignment
    {
        if ($assignment->identity_confirmed_at === null) {
            $assignment->forceFill(['identity_confirmed_at' => now()])->save();

            $this->audit->log(
                eventType: ExamEventType::IdentityConfirmed,
                examAssignmentId: $assignment->id,
            );
        }

        return $assignment;
    }

    public function logout(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
