<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AttemptStatus;
use App\Enums\GradingStatus;
use App\Models\ExamSubject;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ItemAnalysisController
{
    public function __invoke(Request $request, ExamSubject $examSubject, SchoolClass $schoolClass): View
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasAnyRole('admin', 'teacher'), 403);

        if (! $user->isAdmin() && $examSubject->teacher_id !== $user->id) {
            throw new AccessDeniedHttpException();
        }

        abort_unless($examSubject->classes()->whereKey($schoolClass->id)->exists(), 404);
        abort_unless($schoolClass->school_id === $examSubject->exam->school_id, 404);

        $attempts = $examSubject->attempts()
            ->whereHas('examAssignment.student', fn ($query) => $query->where('class_id', $schoolClass->id))
            ->whereNotNull('submitted_at')
            ->whereIn('status', [
                AttemptStatus::Submitted->value,
                AttemptStatus::TimedOut->value,
                AttemptStatus::Graded->value,
            ])
            ->with(['examAssignment.student', 'attemptQuestions.answer', 'attemptQuestions.sourceQuestion'])
            ->get();

        $questions = $attempts
            ->flatMap(fn ($attempt) => $attempt->attemptQuestions)
            ->groupBy(fn ($attemptQuestion) => $attemptQuestion->source_question_id ?? 'snapshot-'.$attemptQuestion->position)
            ->map(function ($responses, $sourceId) use ($attempts): array {
                $sample = $responses->first();
                $snapshot = $sample->question_snapshot ?? [];
                $type = (string) ($snapshot['type'] ?? 'unknown');
                $correct = 0;
                $incorrect = 0;
                $unanswered = 0;
                $pending = 0;

                foreach ($responses as $response) {
                    $answer = $response->answer;
                    $value = $answer?->answer_payload['value'] ?? null;
                    $isBlank = $value === null || $value === '' || $value === [];

                    if ($type === 'essay') {
                        continue;
                    }

                    if ($answer === null || $isBlank) {
                        $unanswered++;
                        continue;
                    }

                    if ($answer->grading_status === GradingStatus::Pending || $answer->score_awarded === null) {
                        $pending++;
                        continue;
                    }

                    if ((float) $answer->score_awarded >= (float) $response->score_weight_snapshot) {
                        $correct++;
                    } else {
                        $incorrect++;
                    }
                }

                $gradedResponses = $correct + $incorrect;
                $difficulty = $gradedResponses > 0 ? $correct / $gradedResponses : null;
                $difficultyLabel = match (true) {
                    $difficulty === null => 'Belum cukup data',
                    $difficulty >= 0.70 => 'Mudah',
                    $difficulty >= 0.30 => 'Sedang',
                    default => 'Sulit',
                };

                return [
                    'position' => $sample->sourceQuestion?->position ?? $sample->position,
                    'prompt' => (string) ($snapshot['prompt'] ?? ''),
                    'type' => $type,
                    'is_essay' => $type === 'essay',
                    'correct' => $correct,
                    'incorrect' => $incorrect,
                    'unanswered' => $unanswered,
                    'pending' => $pending,
                    'difficulty' => $difficulty,
                    'difficulty_percent' => $difficulty === null ? null : round($difficulty * 100, 1),
                    'difficulty_label' => $difficultyLabel,
                    'responded' => $gradedResponses,
                    'total' => $responses->count(),
                ];
            })
            ->sortBy('position')
            ->values();

        return view('staff.item-analysis', [
            'examSubject' => $examSubject->load(['exam.school', 'subject']),
            'schoolClass' => $schoolClass,
            'attemptCount' => $attempts->count(),
            'questions' => $questions,
            'printedAt' => now(),
        ]);
    }
}
