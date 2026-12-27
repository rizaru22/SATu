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
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class QuestionBank extends Component
{
    use WithFileUploads;

    public ?TemporaryUploadedFile $importFile = null;

    public string $importType = 'multiple_choice';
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


    public function downloadTemplate(string $type)
    {
        $this->authorizeTeacher();
        abort_unless(in_array($type, ['multiple_choice', 'multi_select', 'short_answer', 'essay'], true), 404);

        $headers = match ($type) {
            'multiple_choice', 'multi_select' => ['pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci_jawaban', 'bobot'],
            'short_answer' => ['pertanyaan', 'kunci_jawaban', 'jawaban_alternatif', 'bobot'],
            'essay' => ['pertanyaan', 'bobot'],
        };
        $example = match ($type) {
            'multiple_choice' => ['__CONTOH__ Apa ibu kota Indonesia?', 'Jakarta', 'Bandung', 'Surabaya', 'Medan', 'Makassar', 'A', '10'],
            'multi_select' => ['__CONTOH__ Manakah yang termasuk bahasa pemrograman?', 'PHP', 'HTML', 'Python', 'CSS', 'JavaScript', 'A;C;E', '10'],
            'short_answer' => ['__CONTOH__ Apa kepanjangan HTML?', 'HyperText Markup Language', 'Hyper Text Markup Language', '5'],
            'essay' => ['__CONTOH__ Jelaskan manfaat basis data relasional!', '20'],
        };

        return response()->streamDownload(function () use ($headers, $example): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            fputcsv($out, $example);
            fclose($out);
        }, "template-soal-{$type}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importQuestions(RichTextSanitizer $sanitizer): void
    {
        $this->authorizeTeacher();
        $this->validate([
            'selectedExamSubjectId' => ['required', 'exists:exam_subjects,id'],
            'importType' => ['required', 'in:multiple_choice,multi_select,short_answer,essay'],
            'importFile' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $this->accessibleExamSubjectsQuery()->findOrFail($this->selectedExamSubjectId);
        $path = $this->importFile->getRealPath();
        $handle = fopen($path, 'r');
        if ($handle === false) {
            $this->addError('importFile', 'File CSV tidak dapat dibaca.');
            return;
        }

        $headers = fgetcsv($handle);
        if (! is_array($headers)) {
            fclose($handle);
            $this->addError('importFile', 'File CSV kosong atau tidak memiliki header.');
            return;
        }
        $headers = array_map(fn ($value) => strtolower(trim(preg_replace('/^\\xEF\\xBB\\xBF/', '', (string) $value))), $headers);
        $required = match ($this->importType) {
            'multiple_choice', 'multi_select' => ['pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci_jawaban', 'bobot'],
            'short_answer' => ['pertanyaan', 'kunci_jawaban', 'jawaban_alternatif', 'bobot'],
            'essay' => ['pertanyaan', 'bobot'],
        };
        if (array_diff($required, $headers) !== []) {
            fclose($handle);
            $this->addError('importFile', 'Header tidak sesuai dengan template tipe soal yang dipilih. Unduh template yang benar.');
            return;
        }

        $created = 0;
        $errors = [];
        $position = (int) Question::query()->where('exam_subject_id', $this->selectedExamSubjectId)->max('position');
        $line = 1;

        DB::transaction(function () use ($handle, $headers, $required, $sanitizer, &$created, &$errors, &$position, &$line): void {
            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) continue;
                $data = [];
                foreach ($headers as $index => $header) $data[$header] = trim((string) ($row[$index] ?? ''));
                if (str_starts_with($data['pertanyaan'] ?? '', '__CONTOH__')) continue;
                $prompt = $sanitizer->clean($data['pertanyaan'] ?? '');
                if (trim(strip_tags($prompt)) === '') { $errors[] = "Baris {$line}: pertanyaan wajib diisi."; continue; }
                $weight = $data['bobot'] ?? '10';
                if (! is_numeric($weight) || (float) $weight < 0.5 || (float) $weight > 1000) { $errors[] = "Baris {$line}: bobot harus 0,5 sampai 1000."; continue; }

                $options = null; $answerKey = null; $accepted = null;
                if (in_array($this->importType, ['multiple_choice', 'multi_select'], true)) {
                    $options = [];
                    foreach (['a', 'b', 'c', 'd', 'e'] as $key) {
                        $value = trim($data['opsi_'.$key] ?? '');
                        if ($value !== '') $options[] = ['key' => strtoupper($key), 'label' => $sanitizer->clean($value)];
                    }
                    if (count($options) < 2) { $errors[] = "Baris {$line}: minimal opsi A dan B harus diisi."; continue; }
                    $available = array_column($options, 'key');
                    $keys = array_values(array_filter(array_map('trim', preg_split('/[;,|]/', strtoupper($data['kunci_jawaban'] ?? '')) ?: [])));
                    if ($this->importType === 'multiple_choice') {
                        if (count($keys) !== 1 || ! in_array($keys[0], $available, true)) { $errors[] = "Baris {$line}: kunci PG harus satu huruf opsi yang tersedia."; continue; }
                        $answerKey = ['key' => $keys[0]];
                    } else {
                        $keys = array_values(array_unique($keys));
                        if ($keys === [] || array_diff($keys, $available) !== []) { $errors[] = "Baris {$line}: kunci PG kompleks harus berisi huruf opsi yang tersedia, pisahkan dengan titik koma."; continue; }
                        $answerKey = ['keys' => $keys];
                    }
                } elseif ($this->importType === 'short_answer') {
                    $answer = trim($data['kunci_jawaban'] ?? '');
                    if ($answer === '' || mb_strlen($answer) > 255) { $errors[] = "Baris {$line}: kunci isian wajib diisi (maksimal 255 karakter)."; continue; }
                    $answerKey = ['text' => $answer];
                    $alternatives = array_values(array_filter(array_map('trim', explode('|', $data['jawaban_alternatif'] ?? ''))));
                    $accepted = $alternatives ?: null;
                }

                Question::query()->create([
                    'exam_subject_id' => $this->selectedExamSubjectId,
                    'type' => $this->importType,
                    'prompt' => $prompt,
                    'options' => $options,
                    'answer_key' => $answerKey,
                    'accepted_answers' => $accepted,
                    'score_weight' => number_format((float) $weight, 2, '.', ''),
                    'position' => ++$position,
                    'status' => RecordStatus::Active->value,
                ]);
                $created++;
            }
        });
        fclose($handle);
        $this->reset('importFile');
        $this->resetValidation();

        if ($errors !== []) {
            $this->addError('importFile', "Berhasil mengimpor {$created} soal. ".count($errors)." baris dilewati: ".implode(' ', array_slice($errors, 0, 8)));
        } else {
            session()->flash('question_notice', "{$created} soal berhasil diimpor.");
        }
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
