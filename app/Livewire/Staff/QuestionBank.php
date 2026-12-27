<?php

namespace App\Livewire\Staff;

use App\Enums\QuestionType;
use App\Enums\RecordStatus;
use App\Models\ExamSubject;
use App\Models\Question;
use App\Models\User;
use App\Services\QuestionDuplicationService;
use App\Services\RichTextSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class QuestionBank extends Component
{
    public ?int $selectedExamSubjectId = null;

    public ?int $sourceExamSubjectId = null;

    public ?int $editingQuestionId = null;

    public string $type = 'multiple_choice';

    public string $prompt = '';

    public string $optionA = '';

    public string $optionB = '';

    public string $optionC = '';

    public string $optionD = '';

    public string $optionE = '';

    public string $correctSingle = 'A';

    /** @var list<string> */
    public array $correctMulti = [];

    public string $shortAnswerPrimary = '';

    public string $shortAnswerAlternatives = '';

    public string $scoreWeight = '10';

    public function mount(): void
    {
        $this->authorizeTeacher();
        $this->selectedExamSubjectId = $this->accessibleExamSubjectsQuery()->value('id');
    }

    public function addQuestion(RichTextSanitizer $sanitizer): void
    {
        $this->authorizeTeacher();

        $this->validate([
            'selectedExamSubjectId' => ['required', 'exists:exam_subjects,id'],
            'type' => ['required', 'in:multiple_choice,multi_select,short_answer,essay'],
            'prompt' => ['required', 'string'],
            'scoreWeight' => ['required', 'numeric', 'min:0.5', 'max:1000'],
        ]);

        $examSubject = $this->accessibleExamSubjectsQuery()->findOrFail($this->selectedExamSubjectId);
        $cleanPrompt = $sanitizer->clean($this->prompt);
        if (trim(strip_tags($cleanPrompt)) === '') {
            $this->addError('prompt', 'Pertanyaan wajib diisi.');
            return;
        }

        $questionType = QuestionType::from($this->type);

        $options = null;
        $answerKey = null;
        $acceptedAnswers = null;

        if ($questionType === QuestionType::MultipleChoice || $questionType === QuestionType::MultiSelect) {
            $this->validate([
                'optionA' => ['required', 'string'],
                'optionB' => ['required', 'string'],
                'optionC' => ['nullable', 'string'],
                'optionD' => ['nullable', 'string'],
                'optionE' => ['nullable', 'string'],
            ]);

            $options = array_values(array_filter([
                ['key' => 'A', 'label' => trim($this->optionA)],
                ['key' => 'B', 'label' => trim($this->optionB)],
                trim($this->optionC) !== '' ? ['key' => 'C', 'label' => trim($this->optionC)] : null,
                trim($this->optionD) !== '' ? ['key' => 'D', 'label' => trim($this->optionD)] : null,
                trim($this->optionE) !== '' ? ['key' => 'E', 'label' => trim($this->optionE)] : null,
            ]));

            $options = array_map(fn (array $option): array => [...$option, 'label' => $sanitizer->clean($option['label'])], $options);
            foreach (['A', 'B'] as $requiredKey) {
                $requiredOption = collect($options)->firstWhere('key', $requiredKey);
                if ($requiredOption === null || trim(strip_tags($requiredOption['label'])) === '') {
                    $this->addError('option'.$requiredKey, "Opsi {$requiredKey} wajib diisi.");
                    return;
                }
            }

            $availableKeys = array_column($options, 'key');
            if ($questionType === QuestionType::MultipleChoice) {
                if (! in_array($this->correctSingle, $availableKeys, true)) {
                    $this->addError('correctSingle', 'Kunci jawaban harus dipilih dari opsi yang tersedia.');
                    return;
                }
                $answerKey = ['key' => $this->correctSingle];
            } else {
                $this->correctMulti = array_values(array_intersect($this->correctMulti, $availableKeys));
                if ($this->correctMulti === []) {
                    $this->addError('correctMulti', 'Pilih minimal satu kunci jawaban benar.');

                    return;
                }
                $answerKey = ['keys' => $this->correctMulti];
            }
        } elseif ($questionType === QuestionType::ShortAnswer) {
            $this->validate([
                'shortAnswerPrimary' => ['required', 'string', 'max:255'],
            ]);

            $answerKey = ['text' => trim($this->shortAnswerPrimary)];
            $alternatives = array_values(array_filter(array_map(
                fn (string $item): string => trim($item),
                explode(',', $this->shortAnswerAlternatives),
            )));
            $acceptedAnswers = $alternatives !== [] ? $alternatives : null;
        }

        $nextPos = ((int) Question::query()->where('exam_subject_id', $examSubject->id)->max('position')) + 1;

        Question::query()->create([
            'exam_subject_id' => $examSubject->id,
            'type' => $questionType->value,
            'prompt' => $cleanPrompt,
            'options' => $options,
            'answer_key' => $answerKey,
            'accepted_answers' => $acceptedAnswers,
            'score_weight' => number_format((float) $this->scoreWeight, 2, '.', ''),
            'position' => $nextPos,
            'status' => RecordStatus::Active->value,
        ]);

        $this->reset(['prompt', 'optionA', 'optionB', 'optionC', 'optionD', 'optionE', 'correctMulti', 'shortAnswerPrimary', 'shortAnswerAlternatives']);
        $this->correctSingle = 'A';
        $this->dispatch('question-editor-reset');
        session()->flash('question_notice', 'Soal berhasil ditambahkan ke bank soal.');
    }

    public function duplicateFrom(QuestionDuplicationService $duplicationService): void
    {
        $this->authorizeTeacher();

        $this->validate([
            'selectedExamSubjectId' => ['required', 'exists:exam_subjects,id'],
            'sourceExamSubjectId' => ['required', 'exists:exam_subjects,id'],
        ]);

        $target = $this->accessibleExamSubjectsQuery()->findOrFail($this->selectedExamSubjectId);
        $source = ExamSubject::query()->findOrFail($this->sourceExamSubjectId);

        try {
            $count = $duplicationService->duplicateQuestions($source, $target);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->addError('sourceExamSubjectId', $message);
                }
            }

            return;
        }

        session()->flash('question_notice', "{$count} soal berhasil diduplikasi sebagai record baru.");
    }


    public function editQuestion(int $questionId): void
    {
        $this->authorizeTeacher();

        $question = Question::query()->findOrFail($questionId);
        $this->accessibleExamSubjectsQuery()->findOrFail($question->exam_subject_id);

        $this->editingQuestionId = $question->id;
        $this->selectedExamSubjectId = $question->exam_subject_id;
        $this->type = $question->type->value;
        $this->prompt = $question->prompt;
        $this->optionA = collect($question->options ?? [])->firstWhere('key', 'A')['label'] ?? '';
        $this->optionB = collect($question->options ?? [])->firstWhere('key', 'B')['label'] ?? '';
        $this->optionC = collect($question->options ?? [])->firstWhere('key', 'C')['label'] ?? '';
        $this->optionD = collect($question->options ?? [])->firstWhere('key', 'D')['label'] ?? '';
        $this->optionE = collect($question->options ?? [])->firstWhere('key', 'E')['label'] ?? '';
        $this->correctSingle = $question->answer_key['key'] ?? 'A';
        $this->correctMulti = $question->answer_key['keys'] ?? [];
        $this->shortAnswerPrimary = $question->answer_key['text'] ?? '';
        $this->shortAnswerAlternatives = implode(', ', $question->accepted_answers ?? []);
        $this->scoreWeight = (string) $question->score_weight;

        $this->resetValidation();
        $this->dispatch('question-editor-load', fields: [
            'prompt' => $this->prompt,
            'optionA' => $this->optionA,
            'optionB' => $this->optionB,
            'optionC' => $this->optionC,
            'optionD' => $this->optionD,
            'optionE' => $this->optionE,
        ]);
    }

    public function cancelEdit(): void
    {
        $this->editingQuestionId = null;
        $this->reset([
            'prompt', 'optionA', 'optionB', 'optionC', 'optionD', 'optionE',
            'correctMulti', 'shortAnswerPrimary', 'shortAnswerAlternatives',
        ]);
        $this->correctSingle = 'A';
        $this->scoreWeight = '10';
        $this->resetValidation();
        $this->dispatch('question-editor-reset');
    }

    public function updateQuestion(RichTextSanitizer $sanitizer): void
    {
        $this->authorizeTeacher();

        if (! $this->editingQuestionId) {
            return;
        }

        $question = Question::query()->findOrFail($this->editingQuestionId);
        $this->accessibleExamSubjectsQuery()->findOrFail($question->exam_subject_id);

        $this->validate([
            'type' => ['required', 'in:multiple_choice,multi_select,short_answer,essay'],
            'prompt' => ['required', 'string'],
            'scoreWeight' => ['required', 'numeric', 'min:0.5', 'max:1000'],
        ]);

        $prompt = $sanitizer->clean($this->prompt);
        if (trim(strip_tags($prompt)) === '') {
            $this->addError('prompt', 'Pertanyaan wajib diisi.');
            return;
        }

        $questionType = QuestionType::from($this->type);
        $options = null;
        $answerKey = null;
        $acceptedAnswers = null;

        if (in_array($questionType, [QuestionType::MultipleChoice, QuestionType::MultiSelect], true)) {
            $this->validate([
                'optionA' => ['required', 'string'],
                'optionB' => ['required', 'string'],
                'optionC' => ['nullable', 'string'],
                'optionD' => ['nullable', 'string'],
                'optionE' => ['nullable', 'string'],
            ]);

            $options = array_values(array_filter([
                ['key' => 'A', 'label' => trim($this->optionA)],
                ['key' => 'B', 'label' => trim($this->optionB)],
                trim($this->optionC) !== '' ? ['key' => 'C', 'label' => trim($this->optionC)] : null,
                trim($this->optionD) !== '' ? ['key' => 'D', 'label' => trim($this->optionD)] : null,
                trim($this->optionE) !== '' ? ['key' => 'E', 'label' => trim($this->optionE)] : null,
            ]));
            $options = array_map(fn (array $option): array => [...$option, 'label' => $sanitizer->clean($option['label'])], $options);

            foreach (['A', 'B'] as $requiredKey) {
                $requiredOption = collect($options)->firstWhere('key', $requiredKey);
                if ($requiredOption === null || trim(strip_tags($requiredOption['label'])) === '') {
                    $this->addError('option'.$requiredKey, "Opsi {$requiredKey} wajib diisi.");
                    return;
                }
            }

            $availableKeys = array_column($options, 'key');
            if ($questionType === QuestionType::MultipleChoice) {
                if (! in_array($this->correctSingle, $availableKeys, true)) {
                    $this->addError('correctSingle', 'Kunci jawaban harus dipilih dari opsi yang tersedia.');
                    return;
                }
                $answerKey = ['key' => $this->correctSingle];
            } else {
                $keys = array_values(array_intersect($this->correctMulti, $availableKeys));
                if ($keys === []) {
                    $this->addError('correctMulti', 'Pilih minimal satu kunci jawaban benar.');
                    return;
                }
                $answerKey = ['keys' => $keys];
            }
        } elseif ($questionType === QuestionType::ShortAnswer) {
            $this->validate(['shortAnswerPrimary' => ['required', 'string', 'max:255']]);
            $answerKey = ['text' => trim($this->shortAnswerPrimary)];
            $alternatives = array_values(array_filter(array_map(
                fn (string $item): string => trim($item),
                explode(',', $this->shortAnswerAlternatives),
            )));
            $acceptedAnswers = $alternatives !== [] ? $alternatives : null;
        }

        $question->update([
            'type' => $questionType->value,
            'prompt' => $prompt,
            'options' => $options,
            'answer_key' => $answerKey,
            'accepted_answers' => $acceptedAnswers,
            'score_weight' => number_format((float) $this->scoreWeight, 2, '.', ''),
        ]);

        $this->cancelEdit();
        session()->flash('question_notice', 'Soal berhasil diperbarui.');
    }

    public function deactivateQuestion(int $questionId): void
    {
        $this->authorizeTeacher();
        $question = Question::query()->findOrFail($questionId);
        $this->accessibleExamSubjectsQuery()->findOrFail($question->exam_subject_id);
        $question->update(['status' => RecordStatus::Inactive->value]);
    }

    public function render(): View
    {
        $this->authorizeTeacher();

        $examSubjects = $this->accessibleExamSubjectsQuery()
            ->with(['exam', 'subject'])
            ->orderByDesc('id')
            ->get();

        $allExamSubjects = ExamSubject::query()
            ->with(['exam', 'subject'])
            ->orderByDesc('id')
            ->get();

        $questions = $this->selectedExamSubjectId
            ? Question::query()
                ->where('exam_subject_id', $this->selectedExamSubjectId)
                ->where('status', RecordStatus::Active->value)
                ->orderBy('position')
                ->orderBy('id')
                ->get()
            : collect();

        return view('livewire.staff.question-bank', [
            'examSubjects' => $examSubjects,
            'allExamSubjects' => $allExamSubjects,
            'questions' => $questions,
            'types' => QuestionType::cases(),
        ])->layout('layouts.staff', ['title' => 'Bank Soal & Duplikasi']);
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
