<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Models\ExamSubject;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuestionDuplicationService
{
    /**
     * Duplicate active questions from a source exam subject into a target exam subject.
     * Creates fresh question records without carrying over attempts, answers, or results.
     */
    public function duplicateQuestions(ExamSubject $source, ExamSubject $target): int
    {
        if ($source->id === $target->id) {
            throw ValidationException::withMessages([
                'source_exam_subject_id' => 'Mapel ujian sumber dan tujuan tidak boleh sama.',
            ]);
        }

        return DB::transaction(function () use ($source, $target): int {
            $sourceQuestions = Question::query()
                ->where('exam_subject_id', $source->id)
                ->where('status', RecordStatus::Active->value)
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            $nextPosition = ((int) Question::query()
                ->where('exam_subject_id', $target->id)
                ->max('position')) + 1;

            $copiedCount = 0;

            foreach ($sourceQuestions as $question) {
                Question::query()->create([
                    'exam_subject_id' => $target->id,
                    'type' => $question->type->value,
                    'prompt' => $question->prompt,
                    'options' => $question->options,
                    'answer_key' => $question->answer_key,
                    'accepted_answers' => $question->accepted_answers,
                    'score_weight' => $question->score_weight,
                    'position' => $nextPosition++,
                    'copied_from_question_id' => $question->id,
                    'status' => RecordStatus::Active->value,
                ]);

                $copiedCount++;
            }

            return $copiedCount;
        });
    }
}
