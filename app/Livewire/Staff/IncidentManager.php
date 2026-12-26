<?php

namespace App\Livewire\Staff;

use App\Enums\AttemptStatus;
use App\Models\ExamSessionEvent;
use App\Models\StudentExamAttempt;
use App\Models\User;
use App\Services\ExamAttemptService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class IncidentManager extends Component
{
    /** @var array<int, string> */
    public array $unlockReasons = [];

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function unlock(int $attemptId, ExamAttemptService $attemptService): void
    {
        $this->authorizeAdmin();

        /** @var User $actor */
        $actor = auth()->user();
        $attempt = StudentExamAttempt::query()->findOrFail($attemptId);
        $reason = trim($this->unlockReasons[$attemptId] ?? '');

        if ($reason === '') {
            $this->addError("unlockReasons.{$attemptId}", 'Alasan pembukaan sesi wajib diisi.');

            return;
        }

        try {
            $attemptService->unlockAttempt($attempt, $actor, $reason);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->addError("unlockReasons.{$attemptId}", $message);
                }
            }

            return;
        }

        unset($this->unlockReasons[$attemptId]);
        session()->flash('incident_notice', 'Sesi terkunci berhasil dibuka kembali dan dicatat ke audit.');
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        $lockedAttempts = StudentExamAttempt::query()
            ->with([
                'examAssignment.exam',
                'examAssignment.student.schoolClass',
                'examSubject.subject',
                'roomPlacement.room',
            ])
            ->where('status', AttemptStatus::Locked->value)
            ->orderByDesc('updated_at')
            ->get();

        $events = ExamSessionEvent::query()
            ->with(['actor', 'examAssignment.student', 'attempt.examSubject.subject'])
            ->latest('occurred_at')
            ->limit(40)
            ->get();

        return view('livewire.staff.incident-manager', [
            'lockedAttempts' => $lockedAttempts,
            'events' => $events,
        ])->layout('layouts.staff', ['title' => 'Buka Kunci Sesi & Audit']);
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);
    }
}
