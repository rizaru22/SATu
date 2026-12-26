<?php

namespace App\Livewire\Staff;

use App\Enums\AttemptStatus;
use App\Enums\ExamStatus;
use App\Models\Exam;
use App\Models\ExamSessionEvent;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentExamAttempt;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $user?->loadMissing(['school', 'roles']);

        $schoolCount = School::query()->count();
        $studentCount = Student::query()->count();
        $activeExamCount = Exam::query()->where('status', ExamStatus::Active->value)->count();
        $lockedAttemptCount = StudentExamAttempt::query()->where('status', AttemptStatus::Locked->value)->count();
        $recentEvents = ExamSessionEvent::query()
            ->with(['actor', 'examAssignment.student'])
            ->latest('occurred_at')
            ->limit(8)
            ->get();

        return view('livewire.staff.dashboard', [
            'user' => $user,
            'schoolCount' => $schoolCount,
            'studentCount' => $studentCount,
            'activeExamCount' => $activeExamCount,
            'lockedAttemptCount' => $lockedAttemptCount,
            'recentEvents' => $recentEvents,
        ])->layout('layouts.staff', ['title' => 'Dasbor Staf']);
    }
}
