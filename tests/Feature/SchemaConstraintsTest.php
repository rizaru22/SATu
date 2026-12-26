<?php

use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\QueryException;

test('physical schema enforces core unique constraints', function () {
    $school = School::factory()->create(['code' => 'SCH-UNIQ']);

    expect(fn () => School::factory()->create(['code' => 'SCH-UNIQ']))
        ->toThrow(QueryException::class);

    SchoolClass::factory()->create(['school_id' => $school->id, 'code' => 'X-1']);
    expect(fn () => SchoolClass::factory()->create(['school_id' => $school->id, 'code' => 'X-1']))
        ->toThrow(QueryException::class);

    Subject::factory()->create(['school_id' => $school->id, 'code' => 'MTK']);
    expect(fn () => Subject::factory()->create(['school_id' => $school->id, 'code' => 'MTK']))
        ->toThrow(QueryException::class);

    $exam = Exam::factory()->create(['school_id' => $school->id, 'code' => 'SAS-1']);
    expect(fn () => Exam::factory()->create(['school_id' => $school->id, 'code' => 'SAS-1']))
        ->toThrow(QueryException::class);

    $class = SchoolClass::factory()->create(['school_id' => $school->id]);
    $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id]);

    ExamAssignment::factory()->create([
        'exam_id' => $exam->id,
        'student_id' => $student->id,
        'username' => 'unique_user_1',
    ]);

    expect(fn () => ExamAssignment::factory()->create([
        'exam_id' => $exam->id,
        'student_id' => $student->id,
        'username' => 'unique_user_2',
    ]))->toThrow(QueryException::class);

    $otherStudent = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id]);

    expect(fn () => ExamAssignment::factory()->create([
        'exam_id' => $exam->id,
        'student_id' => $otherStudent->id,
        'username' => 'unique_user_1',
    ]))->toThrow(QueryException::class);
});
