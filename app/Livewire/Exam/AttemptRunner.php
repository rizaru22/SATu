<?php

namespace App\Livewire\Exam;

use App\Enums\AttemptStatus;
use App\Enums\QuestionType;
use App\Models\AttemptQuestion;
use App\Models\StudentExamAttempt;
use App\Services\ExamAttemptService;
use App\Services\ParticipantAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class AttemptRunner extends Component
{
    public StudentExamAttempt $attempt;

    public int $currentPosition = 1;

    public string $textAnswer = '';

    /** @var list<string> */
    public array $multiAnswer = [];

    public string $singleAnswer = '';

    public string $saveNotice = '';

    public function mount(StudentExamAttempt $attempt, ParticipantAuthService $participantAuth, ExamAttemptService $attemptService): void
    {
        $assignment = $participantAuth->currentAssignment();

        if ($assignment === null || $attempt->exam_assignment_id !== $assignment->id) {
            abort(403, 'Anda tidak berhak mengakses sesi pengerjaan ini.');
        }

        $this->attempt = $attemptService->expireIfPastDeadline($attempt);
        $this->loadQuestionState();
    }

    public function goToQuestion(int $position, ExamAttemptService $attemptService): void
    {
        $this->attempt = $attemptService->expireIfPastDeadline($this->attempt->refresh());
        $this->currentPosition = max(1, $position);
        $this->saveNotice = '';
        $this->loadQuestionState();
    }

    public function selectSingleOption(string $optionKey, ExamAttemptService $attemptService): void
    {
        $this->singleAnswer = $optionKey;
        $this->persistCurrentAnswer($optionKey, $attemptService);
    }

    public function toggleMultiOption(string $optionKey, ExamAttemptService $attemptService): void
    {
        if (in_array($optionKey, $this->multiAnswer, true)) {
            $this->multiAnswer = array_values(array_diff($this->multiAnswer, [$optionKey]));
        } else {
            $this->multiAnswer[] = $optionKey;
        }

        $this->persistCurrentAnswer($this->multiAnswer, $attemptService);
    }

    public function saveTextAnswer(ExamAttemptService $attemptService): void
    {
        $this->persistCurrentAnswer($this->textAnswer, $attemptService);
    }

    public function recordTabSwitch(ExamAttemptService $attemptService): void
    {
        $this->attempt = $attemptService->recordTabIncident($this->attempt->refresh());
    }

    public function submitExam(ExamAttemptService $attemptService): void
    {
        $this->attempt = $attemptService->submitAttempt($this->attempt->refresh());
        $this->saveNotice = 'Ujian berhasil dikumpulkan.';
    }

    public function checkDeadline(ExamAttemptService $attemptService): void
    {
        $this->attempt = $attemptService->expireIfPastDeadline($this->attempt->refresh());
    }

    public function render(): View
    {
        $this->attempt->load([
            'examAssignment.exam',
            'examAssignment.student',
            'examSubject.subject',
            'attemptQuestions.answer',
        ]);

        $questions = $this->attempt->attemptQuestions;
        $currentQuestion = $questions->firstWhere('position', $this->currentPosition) ?? $questions->first();

        if ($currentQuestion !== null) {
            $this->currentPosition = $currentQuestion->position;
        }

        return view('livewire.exam.attempt-runner', [
            'questions' => $questions,
            'currentQuestion' => $currentQuestion,
            'isInProgress' => $this->attempt->status === AttemptStatus::InProgress,
            'isLocked' => $this->attempt->status === AttemptStatus::Locked,
            'isFinished' => in_array($this->attempt->status, [AttemptStatus::Submitted, AttemptStatus::TimedOut, AttemptStatus::Graded], true),
        ])->layout('layouts.exam', ['title' => $this->attempt->examSubject->subject->name]);
    }

    protected function persistCurrentAnswer(mixed $value, ExamAttemptService $attemptService): void
    {
        $question = AttemptQuestion::query()
            ->where('student_exam_attempt_id', $this->attempt->id)
            ->where('position', $this->currentPosition)
            ->first();

        if ($question === null) {
            return;
        }

        try {
            $attemptService->saveAnswer($this->attempt->refresh(), $question, $value);
            $this->attempt = $this->attempt->refresh();
            $this->saveNotice = 'Jawaban tersimpan '.now()->format('H:i:s');
        } catch (ValidationException $exception) {
            $this->attempt = $this->attempt->refresh();
            $this->addError('answer', $exception->getMessage());
        }
    }

    protected function loadQuestionState(): void
    {
        $question = AttemptQuestion::query()
            ->with('answer')
            ->where('student_exam_attempt_id', $this->attempt->id)
            ->where('position', $this->currentPosition)
            ->first();

        $this->singleAnswer = '';
        $this->multiAnswer = [];
        $this->textAnswer = '';

        if ($question === null || $question->answer === null) {
            return;
        }

        $value = $question->answer->answer_payload['value'] ?? null;
        $type = (string) ($question->question_snapshot['type'] ?? QuestionType::MultipleChoice->value);

        if ($type === QuestionType::MultipleChoice->value && is_string($value)) {
            $this->singleAnswer = $value;
        } elseif ($type === QuestionType::MultiSelect->value && is_array($value)) {
            $this->multiAnswer = array_values(array_map('strval', $value));
        } elseif (is_string($value)) {
            $this->textAnswer = $value;
        }
    }
}
