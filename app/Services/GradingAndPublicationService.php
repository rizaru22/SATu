<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Enums\ExamEventType;
use App\Enums\GradingStatus;
use App\Models\Answer;
use App\Models\ExamSubject;
use App\Models\StudentExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradingAndPublicationService
{
    public function __construct(public AuditService $audit) {}

    public function gradeAnswer(Answer $answer, float $scoreAwarded, User $grader): Answer
    {
        $answer->loadMissing('attemptQuestion.attempt');
        $maxWeight = (float) $answer->attemptQuestion->score_weight_snapshot;

        if ($scoreAwarded < 0 || $scoreAwarded > $maxWeight) {
            throw ValidationException::withMessages([
                'score_awarded' => "Nilai harus berada antara 0 dan {$maxWeight}.",
            ]);
        }

        return DB::transaction(function () use ($answer, $scoreAwarded, $grader): Answer {
            $answer->update([
                'grading_status' => GradingStatus::ManualGraded->value,
                'score_awarded' => number_format($scoreAwarded, 2, '.', ''),
                'graded_by' => $grader->id,
                'graded_at' => now(),
            ]);

            $this->recalculateScoreTotal($answer->attemptQuestion->attempt);

            return $answer->refresh();
        });
    }

    public function recalculateScoreTotal(StudentExamAttempt $attempt): StudentExamAttempt
    {
        $attempt->load(['attemptQuestions.answer']);

        $total = 0.0;
        $hasPending = false;

        foreach ($attempt->attemptQuestions as $attemptQuestion) {
            $answer = $attemptQuestion->answer;

            if ($answer === null || $answer->grading_status === GradingStatus::Pending) {
                $hasPending = true;

                continue;
            }

            $total += (float) ($answer->score_awarded ?? 0);
        }

        $status = (! $hasPending && in_array($attempt->status, [AttemptStatus::Submitted, AttemptStatus::TimedOut, AttemptStatus::Graded], true))
            ? AttemptStatus::Graded
            : $attempt->status;

        $attempt->update([
            'score_total' => number_format($total, 2, '.', ''),
            'status' => $status->value,
        ]);

        return $attempt->refresh();
    }

    public function publishResults(ExamSubject $examSubject, User $actor): ExamSubject
    {
        return DB::transaction(function () use ($examSubject, $actor): ExamSubject {
            $examSubject->update([
                'results_published_at' => now(),
                'published_by' => $actor->id,
            ]);

            $this->audit->log(
                eventType: ExamEventType::ResultsPublished,
                actorUserId: $actor->id,
                metadata: ['exam_subject_id' => $examSubject->id],
            );

            return $examSubject->refresh();
        });
    }

    public function unpublishResults(ExamSubject $examSubject, User $actor): ExamSubject
    {
        return DB::transaction(function () use ($examSubject, $actor): ExamSubject {
            $examSubject->update([
                'results_published_at' => null,
                'published_by' => null,
            ]);

            $this->audit->log(
                eventType: ExamEventType::ResultsUnpublished,
                actorUserId: $actor->id,
                metadata: ['exam_subject_id' => $examSubject->id],
            );

            return $examSubject->refresh();
        });
    }
}
