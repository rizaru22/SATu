<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Enums\ExamEventType;
use App\Enums\ExamStatus;
use App\Enums\GradingStatus;
use App\Enums\QuestionType;
use App\Enums\RecordStatus;
use App\Models\Answer;
use App\Models\AttemptQuestion;
use App\Models\ExamAssignment;
use App\Models\ExamSubject;
use App\Models\Question;
use App\Models\RoomStudentAssignment;
use App\Models\StudentExamAttempt;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamAttemptService
{
    public function __construct(
        public AuditService $audit,
        public RoomTokenService $roomTokens,
    ) {}

    public function startAttempt(ExamAssignment $assignment, ExamSubject $examSubject, string $roomToken): StudentExamAttempt
    {
        $assignment->loadMissing(['exam', 'student']);

        if ($assignment->identity_confirmed_at === null) {
            throw ValidationException::withMessages([
                'roomToken' => 'Konfirmasi identitas peserta terlebih dahulu sebelum memulai ujian.',
            ]);
        }

        if ($examSubject->exam_id !== $assignment->exam_id) {
            throw ValidationException::withMessages([
                'roomToken' => 'Mata pelajaran tidak termasuk dalam judul ujian Anda.',
            ]);
        }

        if (! in_array($examSubject->status, [ExamStatus::Published, ExamStatus::Active], true)) {
            throw ValidationException::withMessages([
                'roomToken' => 'Mata pelajaran ujian belum aktif.',
            ]);
        }

        $now = now();

        if ($examSubject->starts_at !== null && $now->lt($examSubject->starts_at)) {
            throw ValidationException::withMessages([
                'roomToken' => 'Jadwal mata pelajaran ujian belum dimulai.',
            ]);
        }

        if ($examSubject->ends_at !== null && $now->gt($examSubject->ends_at)) {
            throw ValidationException::withMessages([
                'roomToken' => 'Jadwal mata pelajaran ujian sudah berakhir.',
            ]);
        }

        $restrictedClassIds = $examSubject->classes()->pluck('classes.id')->all();

        if ($restrictedClassIds !== [] && ! in_array($assignment->student->class_id, $restrictedClassIds, true)) {
            throw ValidationException::withMessages([
                'roomToken' => 'Mata pelajaran ini tidak diperuntukkan bagi kelas Anda.',
            ]);
        }

        $existingAttempt = StudentExamAttempt::query()
            ->where('exam_assignment_id', $assignment->id)
            ->where('exam_subject_id', $examSubject->id)
            ->first();

        if ($existingAttempt !== null) {
            $existingAttempt = $this->expireIfPastDeadline($existingAttempt);

            if ($existingAttempt->status === AttemptStatus::Locked) {
                throw ValidationException::withMessages([
                    'roomToken' => 'Sesi ujian Anda terkunci. Hubungi administrator untuk membuka sesi.',
                ]);
            }

            if (in_array($existingAttempt->status, [AttemptStatus::Submitted, AttemptStatus::TimedOut, AttemptStatus::Graded], true)) {
                throw ValidationException::withMessages([
                    'roomToken' => 'Anda sudah menyelesaikan ujian untuk mata pelajaran ini.',
                ]);
            }

            return $existingAttempt;
        }

        $placement = RoomStudentAssignment::query()
            ->with('room.sitting')
            ->where('student_id', $assignment->student_id)
            ->whereNull('ends_at')
            ->whereHas('room.sitting', fn ($q) => $q->where('exam_id', $assignment->exam_id))
            ->latest('starts_at')
            ->first();

        if ($placement === null || $placement->room->sitting->status !== RecordStatus::Active) {
            throw ValidationException::withMessages([
                'roomToken' => 'Anda belum ditempatkan pada ruang ujian yang aktif.',
            ]);
        }

        $sitting = $placement->room->sitting;

        if ($now->lt($sitting->starts_at) || $now->gt($sitting->ends_at)) {
            throw ValidationException::withMessages([
                'roomToken' => 'Sesi ruang ujian Anda belum dimulai atau sudah berakhir.',
            ]);
        }

        $this->roomTokens->verifyToken($placement->room, $roomToken, $assignment);

        $questionQuery = Question::query()
            ->where('exam_subject_id', $examSubject->id)
            ->where('status', RecordStatus::Active->value);

        $questions = $examSubject->shuffle_questions
            ? $questionQuery->get()->shuffle()
            : $questionQuery->orderBy('position')->orderBy('id')->get();

        if ($questions->isEmpty()) {
            throw ValidationException::withMessages([
                'roomToken' => 'Soal untuk mata pelajaran ini belum tersedia.',
            ]);
        }

        return DB::transaction(function () use ($assignment, $examSubject, $placement, $questions): StudentExamAttempt {
            $startedAt = now();
            $durationDeadline = $startedAt->addMinutes($examSubject->duration_minutes);
            $deadlineAt = $examSubject->ends_at !== null && $examSubject->ends_at->lt($durationDeadline)
                ? $examSubject->ends_at
                : $durationDeadline;

            $attempt = StudentExamAttempt::query()->create([
                'exam_assignment_id' => $assignment->id,
                'exam_subject_id' => $examSubject->id,
                'room_student_assignment_id' => $placement->id,
                'started_at' => $startedAt,
                'deadline_at' => $deadlineAt,
                'tab_switch_count' => 0,
                'status' => AttemptStatus::InProgress->value,
            ]);

            $position = 1;

            foreach ($questions as $question) {
                $snapshot = $question->toParticipantSnapshot();

                // Shuffle option order once per attempt. Keep original keys for grading.
                if ($examSubject->shuffle_options && is_array($snapshot['options'] ?? null) && count($snapshot['options']) > 1) {
                    $snapshot['options'] = collect($snapshot['options'])->shuffle()->values()->all();
                }

                AttemptQuestion::query()->create([
                    'student_exam_attempt_id' => $attempt->id,
                    'source_question_id' => $question->id,
                    'question_snapshot' => $snapshot,
                    'position' => $position++,
                    'score_weight_snapshot' => $question->score_weight,
                ]);
            }

            $this->audit->log(
                eventType: ExamEventType::AttemptStarted,
                studentExamAttemptId: $attempt->id,
                examAssignmentId: $assignment->id,
                metadata: [
                    'exam_subject_id' => $examSubject->id,
                    'exam_room_id' => $placement->exam_room_id,
                    'deadline_at' => $deadlineAt->toIso8601String(),
                ],
            );

            return $attempt;
        });
    }

    public function saveAnswer(StudentExamAttempt $attempt, AttemptQuestion $attemptQuestion, mixed $value): Answer
    {
        if ($attemptQuestion->student_exam_attempt_id !== $attempt->id) {
            throw ValidationException::withMessages([
                'answer' => 'Soal tidak sesuai dengan sesi pengerjaan.',
            ]);
        }

        $attempt = $this->expireIfPastDeadline($attempt);

        if ($attempt->status !== AttemptStatus::InProgress) {
            throw ValidationException::withMessages([
                'answer' => 'Sesi ujian tidak dapat diubah karena berstatus '.$attempt->status->label().'.',
            ]);
        }

        return Answer::query()->updateOrCreate(
            ['attempt_question_id' => $attemptQuestion->id],
            [
                'answer_payload' => ['value' => $value],
                'saved_at' => now(),
                'grading_status' => GradingStatus::Pending->value,
            ],
        );
    }

    public function recordTabIncident(StudentExamAttempt $attempt, ?string $reason = null): StudentExamAttempt
    {
        if ($attempt->status !== AttemptStatus::InProgress) {
            return $attempt;
        }

        return DB::transaction(function () use ($attempt, $reason): StudentExamAttempt {
            /** @var StudentExamAttempt $lockedAttempt */
            $lockedAttempt = StudentExamAttempt::query()
                ->with('examAssignment.exam')
                ->lockForUpdate()
                ->findOrFail($attempt->id);

            if ($lockedAttempt->status !== AttemptStatus::InProgress) {
                return $lockedAttempt;
            }

            $newCount = $lockedAttempt->tab_switch_count + 1;
            $limit = max(1, $lockedAttempt->examAssignment->exam->tab_switch_limit);
            $shouldLock = $newCount >= $limit;

            $lockedAttempt->update([
                'tab_switch_count' => $newCount,
                'status' => $shouldLock ? AttemptStatus::Locked->value : AttemptStatus::InProgress->value,
            ]);

            $this->audit->log(
                eventType: $shouldLock ? ExamEventType::AttemptLocked : ExamEventType::TabSwitchWarning,
                studentExamAttemptId: $lockedAttempt->id,
                examAssignmentId: $lockedAttempt->exam_assignment_id,
                reason: $reason ?? 'Perpindahan tab / kehilangan fokus jendela ujian',
                metadata: [
                    'tab_switch_count' => $newCount,
                    'tab_switch_limit' => $limit,
                ],
            );

            return $lockedAttempt->refresh();
        });
    }

    public function expireIfPastDeadline(StudentExamAttempt $attempt): StudentExamAttempt
    {
        if (
            $attempt->status === AttemptStatus::InProgress
            && $attempt->deadline_at !== null
            && now()->greaterThanOrEqualTo($attempt->deadline_at)
        ) {
            return $this->submitAttempt($attempt, timedOut: true);
        }

        return $attempt;
    }

    public function submitAttempt(StudentExamAttempt $attempt, bool $timedOut = false): StudentExamAttempt
    {
        return DB::transaction(function () use ($attempt, $timedOut): StudentExamAttempt {
            /** @var StudentExamAttempt $lockedAttempt */
            $lockedAttempt = StudentExamAttempt::query()
                ->with(['attemptQuestions.sourceQuestion', 'attemptQuestions.answer'])
                ->lockForUpdate()
                ->findOrFail($attempt->id);

            if (in_array($lockedAttempt->status, [AttemptStatus::Submitted, AttemptStatus::TimedOut, AttemptStatus::Graded], true)) {
                return $lockedAttempt;
            }

            $submittedAt = now();
            $totalScore = 0.0;
            $hasPendingManual = false;

            foreach ($lockedAttempt->attemptQuestions as $attemptQuestion) {
                $answer = $attemptQuestion->answer ?? Answer::query()->create([
                    'attempt_question_id' => $attemptQuestion->id,
                    'answer_payload' => null,
                    'grading_status' => GradingStatus::Pending->value,
                ]);

                $sourceQuestion = $attemptQuestion->sourceQuestion;
                $typeValue = (string) ($attemptQuestion->question_snapshot['type'] ?? $sourceQuestion?->type->value ?? QuestionType::MultipleChoice->value);
                $type = QuestionType::from($typeValue);
                $weight = (float) $attemptQuestion->score_weight_snapshot;
                $rawValue = $answer->answer_payload['value'] ?? null;

                if ($type === QuestionType::Essay || $sourceQuestion === null) {
                    $answer->update([
                        'submitted_at' => $submittedAt,
                        'grading_status' => GradingStatus::Pending->value,
                    ]);
                    $hasPendingManual = true;

                    continue;
                }

                $awarded = $this->evaluateObjectiveAnswer($type, $sourceQuestion, $rawValue, $weight);
                $totalScore += $awarded;

                $answer->update([
                    'submitted_at' => $submittedAt,
                    'grading_status' => GradingStatus::AutoGraded->value,
                    'score_awarded' => number_format($awarded, 2, '.', ''),
                    'graded_at' => $submittedAt,
                ]);
            }

            $finalStatus = match (true) {
                $timedOut => AttemptStatus::TimedOut,
                $hasPendingManual => AttemptStatus::Submitted,
                default => AttemptStatus::Graded,
            };

            $lockedAttempt->update([
                'submitted_at' => $submittedAt,
                'closed_at' => $submittedAt,
                'status' => $finalStatus->value,
                'score_total' => number_format($totalScore, 2, '.', ''),
            ]);

            $this->audit->log(
                eventType: $timedOut ? ExamEventType::AttemptTimedOut : ExamEventType::AttemptSubmitted,
                studentExamAttemptId: $lockedAttempt->id,
                examAssignmentId: $lockedAttempt->exam_assignment_id,
                metadata: [
                    'score_total' => $lockedAttempt->score_total,
                    'has_pending_manual' => $hasPendingManual,
                ],
            );

            return $lockedAttempt->refresh();
        });
    }

    /**
     * Unlock a locked exam attempt. Strictly restricted to administrators with a mandatory reason.
     */
    public function unlockAttempt(StudentExamAttempt $attempt, User $actor, string $reason): StudentExamAttempt
    {
        if (! $actor->isAdmin() && ! $actor->hasPermission('attempts.unlock')) {
            throw new AuthorizationException('Hanya administrator yang berwenang membuka sesi terkunci.');
        }

        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembukaan sesi wajib diisi.',
            ]);
        }

        if ($attempt->status !== AttemptStatus::Locked) {
            throw ValidationException::withMessages([
                'reason' => 'Hanya sesi dengan status terkunci yang dapat dibuka.',
            ]);
        }

        return DB::transaction(function () use ($attempt, $actor, $trimmedReason): StudentExamAttempt {
            $deadline = $attempt->deadline_at;

            if ($deadline !== null && $deadline->isPast()) {
                $deadline = now()->addMinutes(5);
            }

            $attempt->update([
                'status' => AttemptStatus::InProgress->value,
                'deadline_at' => $deadline,
            ]);

            $this->audit->log(
                eventType: ExamEventType::AttemptUnlocked,
                studentExamAttemptId: $attempt->id,
                examAssignmentId: $attempt->exam_assignment_id,
                actorUserId: $actor->id,
                reason: $trimmedReason,
            );

            return $attempt->refresh();
        });
    }

    /**
     * Normalize short answers by trimming edge whitespace and lowercasing only,
     * preserving punctuation and number formatting per PRD.
     */
    public function matchesShortAnswer(string $submitted, Question $question): bool
    {
        $normalizedSubmitted = Str::lower(trim($submitted));

        if ($normalizedSubmitted === '') {
            return false;
        }

        $candidates = [];
        $primary = $question->answer_key['text'] ?? null;

        if (is_string($primary) && trim($primary) !== '') {
            $candidates[] = $primary;
        }

        if (is_array($question->accepted_answers)) {
            foreach ($question->accepted_answers as $alternative) {
                if (trim($alternative) !== '') {
                    $candidates[] = $alternative;
                }
            }
        }

        foreach ($candidates as $candidate) {
            if (Str::lower(trim($candidate)) === $normalizedSubmitted) {
                return true;
            }
        }

        return false;
    }

    protected function evaluateObjectiveAnswer(
        QuestionType $type,
        Question $question,
        mixed $rawValue,
        float $weight,
    ): float {
        if ($type === QuestionType::MultipleChoice) {
            $expected = $question->answer_key['key'] ?? null;

            return is_string($rawValue) && is_string($expected) && $rawValue === $expected ? $weight : 0.0;
        }

        if ($type === QuestionType::MultiSelect) {
            $expected = $question->answer_key['keys'] ?? [];

            if (! is_array($rawValue) || ! is_array($expected) || $expected === []) {
                return 0.0;
            }

            $actualKeys = array_values(array_unique(array_map('strval', $rawValue)));
            $expectedKeys = array_values(array_unique(array_map('strval', $expected)));
            sort($actualKeys);
            sort($expectedKeys);

            return $actualKeys === $expectedKeys ? $weight : 0.0;
        }

        if ($type === QuestionType::ShortAnswer && is_string($rawValue)) {
            return $this->matchesShortAnswer($rawValue, $question) ? $weight : 0.0;
        }

        return 0.0;
    }
}
