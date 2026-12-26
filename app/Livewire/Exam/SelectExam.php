<?php

namespace App\Livewire\Exam;

use App\Models\ExamAssignment;
use App\Services\ParticipantAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class SelectExam extends Component
{
    public string $examCode = '';

    public function mount(ParticipantAuthService $participantAuth): void
    {
        $assignment = $participantAuth->currentAssignment();

        if ($assignment === null) {
            $this->redirectRoute('exam.login');
            return;
        }

        if ($participantAuth->hasSelectedExam()) {
            $this->redirectRoute($assignment->identity_confirmed_at !== null ? 'exam.home' : 'exam.confirm');
            return;
        }

        $this->examCode = $assignment->exam->code;
    }

    public function select(ParticipantAuthService $participantAuth): void
    {
        $assignment = $participantAuth->currentAssignment();

        if ($assignment === null) {
            $this->redirectRoute('exam.login');
            return;
        }

        $this->validate(['examCode' => ['required', 'string', 'max:50']]);

        try {
            $participantAuth->selectExam($assignment, $this->examCode);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
            return;
        }

        $this->redirectRoute($assignment->identity_confirmed_at !== null ? 'exam.home' : 'exam.confirm');
    }

    public function logout(ParticipantAuthService $participantAuth): void
    {
        $participantAuth->logout();
        $this->redirectRoute('exam.login');
    }

    public function render(ParticipantAuthService $participantAuth): View
    {
        $assignment = $participantAuth->currentAssignment();

        abort_if($assignment === null, 403, 'Sesi peserta tidak ditemukan.');

        return view('livewire.exam.select-exam', ['assignment' => $assignment])
            ->layout('layouts.exam', ['title' => 'Pilih Ujian']);
    }
}
