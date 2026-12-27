<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AttemptStatus;
use App\Models\ExamSubject;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PrintGradesController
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

        $assignments = $examSubject->exam->examAssignments()
            ->whereHas('student', fn ($query) => $query->where('class_id', $schoolClass->id))
            ->with([
                'student.schoolClass',
                'attempts' => fn ($query) => $query
                    ->where('exam_subject_id', $examSubject->id)
                    ->with('attemptQuestions.answer'),
            ])
            ->get()
            ->sortBy(fn ($assignment) => mb_strtolower($assignment->student->name))
            ->values();

        $rows = $assignments->map(function ($assignment): array {
            $attempt = $assignment->attempts->sortByDesc('updated_at')->first();
            $remainingSeconds = null;

            if ($attempt) {
                if ($attempt->status === AttemptStatus::TimedOut) {
                    $remainingSeconds = 0;
                } elseif ($attempt->submitted_at && $attempt->deadline_at) {
                    $remainingSeconds = max(0, $attempt->submitted_at->diffInSeconds($attempt->deadline_at, false));
                } elseif ($attempt->deadline_at) {
                    $remainingSeconds = max(0, now()->diffInSeconds($attempt->deadline_at, false));
                }
            }

            return [
                'name' => $assignment->student->name,
                'remaining' => $remainingSeconds === null
                    ? '-'
                    : sprintf('%02d:%02d:%02d', intdiv($remainingSeconds, 3600), intdiv($remainingSeconds % 3600, 60), $remainingSeconds % 60),
                'score' => $attempt?->score_total !== null ? number_format((float) $attempt->score_total, 2, ',', '.') : '-',
            ];
        });

        return view('staff.print-grades', [
            'examSubject' => $examSubject->load(['exam.school', 'subject']),
            'schoolClass' => $schoolClass,
            'rows' => $rows,
            'printedAt' => now(),
            'dateExamined' => $examSubject->exam->starts_at?->format('d F Y'),  
        ]);
    }
}
