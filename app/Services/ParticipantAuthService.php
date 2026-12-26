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

    public const SELECTED_EXAM_KEY = 'satu.participant_exam_selected';

    public function __construct(public AuditService $audit) {}

    /**
     * Authenticate using the exam-specific username and password only.
     * The assignment remains bound to its own exam and is selected in the next step.
     */
    public function authenticate(string $username, string $password, string $ip): ExamAssignment
    {
        $normalizedUsername = trim($username);
        $throttleKey = 'participant-login:'.Str::lower($normalizedUsername).'|'.$ip;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $assignment = ExamAssignment::query()
            ->with(['exam.school', 'student'])
            ->where('username', $normalizedUsername)
            ->whereHas('exam', fn ($query) => $query->whereIn('status', [
                ExamStatus::Published->value,
                ExamStatus::Active->value,
            ]))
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
                metadata: ['username' => $normalizedUsername, 'ip' => $ip],
            );

            throw ValidationException::withMessages([
                'username' => 'Username atau password tidak valid, atau akun ujian tidak tersedia.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        session()->put(self::SESSION_KEY, $assignment->id);
        session()->forget(self::SELECTED_EXAM_KEY);
        session()->regenerate();

        $this->audit->log(
            eventType: ExamEventType::ParticipantLoginSuccess,
            examAssignmentId: $assignment->id,
            metadata: ['ip' => $ip],
        );

        return $assignment;
    }

    /**
     * Confirm that the exam selected by the participant is exactly the exam
     * linked to the authenticated exam assignment, and that room placement exists.
     */
    public function selectExam(ExamAssignment $assignment, string $examCode): void
    {
        $normalizedCode = Str::upper(trim($examCode));
        $assignment->loadMissing(['exam', 'student.activeRoomAssignment.room.sitting']);

        $placement = $assignment->student->activeRoomAssignment;
        $isCorrectExam = Str::upper($assignment->exam->code) === $normalizedCode;
        $isExamAvailable = in_array($assignment->exam->status, [
            ExamStatus::Published,
            ExamStatus::Active,
        ], true);
        $isCorrectPlacement = $placement !== null
            && $placement->room !== null
            && $placement->room->sitting !== null
            && (int) $placement->room->sitting->exam_id === (int) $assignment->exam_id;

        if (! $isCorrectExam || ! $isExamAvailable || ! $isCorrectPlacement) {
            $this->audit->log(
                eventType: ExamEventType::ParticipantLoginFailed,
                examAssignmentId: $assignment->id,
                metadata: [
                    'reason' => 'exam_selection_invalid_or_unavailable',
                    'submitted_exam_code' => $normalizedCode,
                ],
            );

            throw ValidationException::withMessages([
                'examCode' => 'Ujian tidak tersedia untuk akun ini atau penempatan sesi dan ruang belum valid.',
            ]);
        }

        session()->put(self::SELECTED_EXAM_KEY, true);
    }

    public function hasSelectedExam(): bool
    {
        return (bool) session()->get(self::SELECTED_EXAM_KEY, false);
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
            session()->forget([self::SESSION_KEY, self::SELECTED_EXAM_KEY]);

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
        session()->forget([self::SESSION_KEY, self::SELECTED_EXAM_KEY]);
    }
}
