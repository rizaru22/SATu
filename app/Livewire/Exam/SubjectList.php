<?php

namespace App\Livewire\Exam;

use App\Models\ExamAssignment;
use App\Models\ExamSubject;
use App\Services\ExamAttemptService;
use App\Services\ParticipantAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class SubjectList extends Component
{
    public string $roomToken = '';

    public ?int $selectedExamSubjectId = null;

    public function selectSubject(int $examSubjectId): void
    {
        $this->resetErrorBag('roomToken');
        $this->selectedExamSubjectId = $examSubjectId;
        $this->roomToken = '';
    }

    public function startWithToken(ParticipantAuthService $participantAuth, ExamAttemptService $attemptService): void
    {
        $assignment = $this->resolveAssignment($participantAuth);
        $this->roomToken = Str::upper(trim($this->roomToken));

        $this->validate([
            'selectedExamSubjectId' => ['required', 'integer'],
            'roomToken' => ['required', 'string', 'size:5'],
        ], [
            'roomToken.size' => 'Token ruang harus terdiri dari 5 karakter.',
        ]);

        $examSubject = ExamSubject::query()
            ->where('exam_id', $assignment->exam_id)
            ->findOrFail($this->selectedExamSubjectId);

        try {
            $attempt = $attemptService->startAttempt($assignment, $examSubject, $this->roomToken);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field === 'roomToken' ? 'roomToken' : 'roomToken', $message);
                }
            }

            return;
        }

        $this->redirectRoute('exam.attempt', ['attempt' => $attempt->id]);
    }

    public function logout(ParticipantAuthService $participantAuth): void
    {
        $participantAuth->logout();
        $this->redirectRoute('exam.login');
    }

    public function render(ParticipantAuthService $participantAuth): View
    {
        $assignment = $this->resolveAssignment($participantAuth);
        $studentClassId = $assignment->student->class_id;

        $examSubjects = ExamSubject::query()
            ->with(['subject', 'classes'])
            ->where('exam_id', $assignment->exam_id)
            ->orderBy('starts_at')
            ->get()
            ->filter(function (ExamSubject $examSubject) use ($studentClassId): bool {
                if ($examSubject->classes->isEmpty()) {
                    return true;
                }

                return $studentClassId !== null && $examSubject->classes->contains('id', $studentClassId);
            })
            ->values();

        $attemptsBySubject = $assignment->attempts()
            ->get()
            ->keyBy('exam_subject_id');

        return view('livewire.exam.subject-list', [
            'assignment' => $assignment,
            'examSubjects' => $examSubjects,
            'attemptsBySubject' => $attemptsBySubject,
        ])->layout('layouts.exam', ['title' => 'Daftar Mata Pelajaran']);
    }

    protected function resolveAssignment(ParticipantAuthService $participantAuth): ExamAssignment
    {
        $assignment = $participantAuth->currentAssignment();

        if ($assignment === null) {
            abort(403, 'Sesi peserta tidak ditemukan.');
        }

        return $assignment;
    }
}
