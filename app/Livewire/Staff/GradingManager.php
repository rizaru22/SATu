<?php

namespace App\Livewire\Staff;

use App\Models\Answer;
use App\Models\ExamSubject;
use App\Models\StudentExamAttempt;
use App\Models\User;
use App\Services\GradingAndPublicationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class GradingManager extends Component
{
    public ?int $selectedExamSubjectId = null;

    /** @var array<int, string> */
    public array $manualScores = [];

    public function mount(): void
    {
        $this->authorizeTeacher();
        $this->selectedExamSubjectId = $this->accessibleExamSubjectsQuery()->value('id');
    }

    public function saveScore(int $answerId, GradingAndPublicationService $gradingService): void
    {
        $this->authorizeTeacher();

        $rawScore = $this->manualScores[$answerId] ?? null;

        if ($rawScore === null || ! is_numeric($rawScore)) {
            $this->addError("manualScores.{$answerId}", 'Nilai harus berupa angka.');

            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        $answer = Answer::query()->with('attemptQuestion.attempt')->findOrFail($answerId);
        $this->accessibleExamSubjectsQuery()->findOrFail($answer->attemptQuestion->attempt->exam_subject_id);

        try {
            $gradingService->gradeAnswer($answer, (float) $rawScore, $actor);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->addError("manualScores.{$answerId}", $message);
                }
            }

            return;
        }

        session()->flash('grading_notice', 'Nilai jawaban berhasil disimpan.');
    }

    public function publishResults(GradingAndPublicationService $gradingService): void
    {
        $this->authorizeTeacher();

        if ($this->selectedExamSubjectId === null) {
            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        $examSubject = $this->accessibleExamSubjectsQuery()->findOrFail($this->selectedExamSubjectId);
        $gradingService->publishResults($examSubject, $actor);
        session()->flash('grading_notice', 'Nilai berhasil dipublikasikan ke peserta.');
    }

    public function unpublishResults(GradingAndPublicationService $gradingService): void
    {
        $this->authorizeTeacher();

        if ($this->selectedExamSubjectId === null) {
            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        $examSubject = $this->accessibleExamSubjectsQuery()->findOrFail($this->selectedExamSubjectId);
        $gradingService->unpublishResults($examSubject, $actor);
        session()->flash('grading_notice', 'Publikasi nilai ditarik kembali.');
    }

    public function render(): View
    {
        $this->authorizeTeacher();

        $examSubjects = $this->accessibleExamSubjectsQuery()
            ->with(['exam', 'subject'])
            ->orderByDesc('id')
            ->get();

        $selectedSubject = $this->selectedExamSubjectId
            ? $this->accessibleExamSubjectsQuery()->with(['exam', 'subject', 'classes'])->find($this->selectedExamSubjectId)
            : null;

        $attempts = $selectedSubject
            ? StudentExamAttempt::query()
                ->with(['examAssignment.student.schoolClass', 'attemptQuestions.answer'])
                ->where('exam_subject_id', $selectedSubject->id)
                ->latest('updated_at')
                ->get()
            : collect();

        return view('livewire.staff.grading-manager', [
            'examSubjects' => $examSubjects,
            'selectedSubject' => $selectedSubject,
            'attempts' => $attempts,
        ])->layout('layouts.staff', ['title' => 'Penilaian & Publikasi Nilai']);
    }

    /**
     * @return Builder<ExamSubject>
     */
    protected function accessibleExamSubjectsQuery()
    {
        /** @var User $user */
        $user = auth()->user();

        $query = ExamSubject::query();

        if (! $user->isAdmin()) {
            $query->where('teacher_id', $user->id);
        }

        return $query;
    }

    protected function authorizeTeacher(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasAnyRole('admin', 'teacher'), 403);
    }
}
