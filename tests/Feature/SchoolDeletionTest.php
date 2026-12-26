<?php

use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamRoom;
use App\Models\ExamSitting;
use App\Models\ExamSubject;
use App\Models\Question;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\DeleteSchoolService;
use Illuminate\Support\Facades\DB;

test('deleting a school permanently removes its complete exam and academic data tree', function () {
    $school = School::factory()->create();
    $schoolUser = User::factory()->create(['school_id' => $school->id]);

    $otherSchool = School::factory()->create();
    $otherUser = User::factory()->create(['school_id' => $otherSchool->id]);
    $otherClass = SchoolClass::factory()->create(['school_id' => $otherSchool->id]);

    $class = SchoolClass::factory()->create(['school_id' => $school->id]);
    $student = Student::factory()->create([
        'school_id' => $school->id,
        'class_id' => $class->id,
    ]);
    $subject = Subject::factory()->create(['school_id' => $school->id]);
    $exam = Exam::factory()->create([
        'school_id' => $school->id,
        'created_by' => $schoolUser->id,
    ]);
    $examSubject = ExamSubject::factory()->create([
        'exam_id' => $exam->id,
        'subject_id' => $subject->id,
        'teacher_id' => $schoolUser->id,
    ]);
    $question = Question::factory()->create(['exam_subject_id' => $examSubject->id]);
    $sitting = ExamSitting::factory()->create(['exam_id' => $exam->id]);
    $room = ExamRoom::factory()->create([
        'exam_sitting_id' => $sitting->id,
        'proctor_id' => $schoolUser->id,
    ]);
    $assignment = ExamAssignment::factory()->create([
        'exam_id' => $exam->id,
        'student_id' => $student->id,
        'issued_by' => $schoolUser->id,
    ]);

    $now = now();
    $roomPlacementId = DB::table('room_student_assignments')->insertGetId([
        'student_id' => $student->id,
        'exam_room_id' => $room->id,
        'assigned_by' => $schoolUser->id,
        'starts_at' => $now,
        'ends_at' => null,
        'reason' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $attemptId = DB::table('student_exam_attempts')->insertGetId([
        'exam_assignment_id' => $assignment->id,
        'exam_subject_id' => $examSubject->id,
        'room_student_assignment_id' => $roomPlacementId,
        'status' => 'not_started',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $attemptQuestionId = DB::table('attempt_questions')->insertGetId([
        'student_exam_attempt_id' => $attemptId,
        'source_question_id' => $question->id,
        'question_snapshot' => json_encode(['prompt' => 'Question snapshot']),
        'position' => 1,
        'score_weight_snapshot' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('answers')->insert([
        'attempt_question_id' => $attemptQuestionId,
        'answer_payload' => json_encode(['answer' => 'A']),
        'grading_status' => 'pending',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('exam_session_events')->insert([
        'student_exam_attempt_id' => $attemptId,
        'exam_assignment_id' => $assignment->id,
        'actor_user_id' => $schoolUser->id,
        'event_type' => 'attempt_started',
        'occurred_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('room_tokens')->insert([
        'exam_room_id' => $room->id,
        'token_hash' => 'test-token-hash',
        'starts_at' => $now,
        'expires_at' => $now->addHour(),
        'created_by' => $schoolUser->id,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('exam_class_subjects')->insert([
        'exam_subject_id' => $examSubject->id,
        'class_id' => $class->id,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('credential_issuance_batches')->insert([
        'exam_id' => $exam->id,
        'batch_code' => 'BATCH-DELETE-TEST',
        'created_by' => $schoolUser->id,
        'recipient_count' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $importBatchId = DB::table('import_batches')->insertGetId([
        'school_id' => $school->id,
        'entity_type' => 'students',
        'file_name' => 'students.csv',
        'status' => 'invalid',
        'created_by' => $schoolUser->id,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('import_row_errors')->insert([
        'import_batch_id' => $importBatchId,
        'row_number' => 2,
        'message' => 'Invalid row',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    app(DeleteSchoolService::class)->delete($school);

    expect(School::query()->find($school->id))->toBeNull()
        ->and(User::query()->find($schoolUser->id))->toBeNull()
        ->and(SchoolClass::query()->find($class->id))->toBeNull()
        ->and(Student::query()->find($student->id))->toBeNull()
        ->and(Subject::query()->find($subject->id))->toBeNull()
        ->and(Exam::query()->find($exam->id))->toBeNull()
        ->and(ExamSubject::query()->find($examSubject->id))->toBeNull()
        ->and(Question::query()->find($question->id))->toBeNull()
        ->and(ExamSitting::query()->find($sitting->id))->toBeNull()
        ->and(ExamRoom::query()->find($room->id))->toBeNull()
        ->and(DB::table('exam_assignments')->where('id', $assignment->id)->exists())->toBeFalse()
        ->and(DB::table('student_exam_attempts')->where('id', $attemptId)->exists())->toBeFalse()
        ->and(DB::table('attempt_questions')->where('id', $attemptQuestionId)->exists())->toBeFalse()
        ->and(DB::table('answers')->where('attempt_question_id', $attemptQuestionId)->exists())->toBeFalse()
        ->and(DB::table('room_student_assignments')->where('id', $roomPlacementId)->exists())->toBeFalse()
        ->and(DB::table('import_batches')->where('id', $importBatchId)->exists())->toBeFalse()
        ->and(School::query()->find($otherSchool->id))->not->toBeNull()
        ->and(User::query()->find($otherUser->id))->not->toBeNull()
        ->and(SchoolClass::query()->find($otherClass->id))->not->toBeNull();
});
