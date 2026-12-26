<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Support\Facades\DB;

class DeleteSchoolService
{
    public function delete(School $school): void
    {
        DB::transaction(function () use ($school): void {
            $school = School::query()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            $schoolId = $school->id;

            $userIds = DB::table('users')->where('school_id', $schoolId)->pluck('id')->all();
            $classIds = DB::table('classes')->where('school_id', $schoolId)->pluck('id')->all();
            $studentIds = DB::table('students')->where('school_id', $schoolId)->pluck('id')->all();
            $subjectIds = DB::table('subjects')->where('school_id', $schoolId)->pluck('id')->all();
            $examIds = DB::table('exams')->where('school_id', $schoolId)->pluck('id')->all();
            $importBatchIds = DB::table('import_batches')->where('school_id', $schoolId)->pluck('id')->all();

            $examSubjectIds = DB::table('exam_subjects')
                ->whereIn('exam_id', $examIds)
                ->pluck('id')
                ->all();
            $examSittingIds = DB::table('exam_sittings')
                ->whereIn('exam_id', $examIds)
                ->pluck('id')
                ->all();
            $examRoomIds = DB::table('exam_rooms')
                ->whereIn('exam_sitting_id', $examSittingIds)
                ->pluck('id')
                ->all();
            $examAssignmentIds = DB::table('exam_assignments')
                ->whereIn('exam_id', $examIds)
                ->orWhereIn('student_id', $studentIds)
                ->pluck('id')
                ->all();
            $roomStudentAssignmentIds = DB::table('room_student_assignments')
                ->whereIn('student_id', $studentIds)
                ->orWhereIn('exam_room_id', $examRoomIds)
                ->pluck('id')
                ->all();
            $attemptIds = DB::table('student_exam_attempts')
                ->whereIn('exam_assignment_id', $examAssignmentIds)
                ->orWhereIn('exam_subject_id', $examSubjectIds)
                ->pluck('id')
                ->all();
            $attemptQuestionIds = DB::table('attempt_questions')
                ->whereIn('student_exam_attempt_id', $attemptIds)
                ->pluck('id')
                ->all();

            // Remove leaf records first because most foreign keys intentionally restrict deletion.
            DB::table('answers')->whereIn('attempt_question_id', $attemptQuestionIds)->delete();
            DB::table('exam_session_events')
                ->whereIn('student_exam_attempt_id', $attemptIds)
                ->orWhereIn('exam_assignment_id', $examAssignmentIds)
                ->delete();
            DB::table('attempt_questions')->whereIn('id', $attemptQuestionIds)->delete();
            DB::table('student_exam_attempts')->whereIn('id', $attemptIds)->delete();

            DB::table('room_student_assignments')->whereIn('id', $roomStudentAssignmentIds)->delete();
            DB::table('room_tokens')->whereIn('exam_room_id', $examRoomIds)->delete();
            DB::table('exam_rooms')->whereIn('id', $examRoomIds)->delete();
            DB::table('exam_sittings')->whereIn('id', $examSittingIds)->delete();

            DB::table('credential_issuance_batches')->whereIn('exam_id', $examIds)->delete();
            DB::table('exam_assignments')->whereIn('id', $examAssignmentIds)->delete();
            DB::table('exam_class_subjects')
                ->whereIn('exam_subject_id', $examSubjectIds)
                ->orWhereIn('class_id', $classIds)
                ->delete();
            DB::table('questions')->whereIn('exam_subject_id', $examSubjectIds)->delete();
            DB::table('exam_subjects')->whereIn('id', $examSubjectIds)->delete();
            DB::table('exams')->whereIn('id', $examIds)->delete();

            // import_row_errors are removed by the import_batches foreign-key cascade.
            DB::table('import_batches')->whereIn('id', $importBatchIds)->delete();

            DB::table('students')->whereIn('id', $studentIds)->delete();
            DB::table('classes')->whereIn('id', $classIds)->delete();
            DB::table('subjects')->whereIn('id', $subjectIds)->delete();

            // role_user and passkeys are removed by their existing foreign-key cascades.
            DB::table('users')->whereIn('id', $userIds)->delete();
            $school->delete();
        });
    }
}
