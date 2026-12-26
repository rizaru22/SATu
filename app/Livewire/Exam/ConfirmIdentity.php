<?php

namespace App\Livewire\Exam;

use App\Models\ExamAssignment;
use App\Services\ParticipantAuthService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ConfirmIdentity extends Component
{
    public function confirm(ParticipantAuthService $participantAuth): void
    {
        $assignment = $this->resolveAssignment($participantAuth);
        $participantAuth->confirmIdentity($assignment);

        $this->redirectRoute('exam.home');
    }

    public function logout(ParticipantAuthService $participantAuth): void
    {
        $participantAuth->logout();
        $this->redirectRoute('exam.login');
    }

    public function render(ParticipantAuthService $participantAuth): View
    {
        $assignment = $this->resolveAssignment($participantAuth);

        return view('livewire.exam.confirm-identity', [
            'assignment' => $assignment,
        ])->layout('layouts.exam', ['title' => 'Konfirmasi Identitas']);
    }

    protected function resolveAssignment(ParticipantAuthService $participantAuth): ExamAssignment
    {
        $assignment = $participantAuth->currentAssignment();

        if ($assignment === null) {
            abort(403, 'Sesi peserta tidak ditemukan.');
        }

        if (! $participantAuth->hasSelectedExam()) {
            $this->redirectRoute('exam.select');
            abort(403, 'Peserta harus memilih ujian terlebih dahulu.');
        }

        return $assignment;
    }
}
