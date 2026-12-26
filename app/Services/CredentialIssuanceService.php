<?php

namespace App\Services;

use App\Enums\ExamEventType;
use App\Enums\RecordStatus;
use App\Models\CredentialIssuanceBatch;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class CredentialIssuanceService
{
    public function __construct(public AuditService $audit) {}

    /**
     * Issue credentials for active students in the exam's school who do not have one yet.
     * Plaintext passwords are returned for immediate printing and retained only as encrypted printable values.
     *
     * @param  list<int>|null  $studentIds
     * @return array{batch: CredentialIssuanceBatch, cards: list<array<string, mixed>>}
     */
    public function issueForExam(Exam $exam, User $actor, ?array $studentIds = null, ?string $notes = null): array
    {
        return DB::transaction(function () use ($exam, $actor, $studentIds, $notes): array {
            $exam->loadMissing('school');
            $query = Student::query()
                ->with(['schoolClass', 'roomAssignments.room.sitting'])
                ->where('school_id', $exam->school_id)
                ->where('status', RecordStatus::Active->value)
                ->whereDoesntHave('examAssignments', fn ($q) => $q->where('exam_id', $exam->id))
                ->whereHas('roomAssignments', fn ($q) => $q->whereNull('ends_at')->whereHas('room.sitting', fn ($s) => $s->where('exam_id', $exam->id)));

            if ($studentIds !== null && $studentIds !== []) {
                $query->whereIn('id', $studentIds);
            }

            /** @var Collection<int, Student> $students */
            $students = $query->orderBy('name')->get();
            $cards = [];

            foreach ($students as $student) {
                $username = $this->generateUniqueUsername($exam, $student);
                $plainPassword = $this->generatePlainPassword();

                $assignment = ExamAssignment::query()->create([
                    'exam_id' => $exam->id,
                    'student_id' => $student->id,
                    'username' => $username,
                    'password' => $plainPassword,
                    'printable_password' => Crypt::encryptString($plainPassword),
                    'status' => RecordStatus::Active->value,
                    'issued_at' => now(),
                    'issued_by' => $actor->id,
                ]);

                $this->audit->log(
                    eventType: ExamEventType::CredentialIssued,
                    examAssignmentId: $assignment->id,
                    actorUserId: $actor->id,
                );

                $cards[] = [
                    'assignment_id' => $assignment->id,
                    'student_name' => $student->name,
                    'nisn' => $student->nisn,
                    'student_number' => $student->student_number,
                    'class_name' => $student->schoolClass->name ?? '-',
                    'exam_code' => $exam->code,
                    'exam_title' => $exam->title,
                    'school_name' => $exam->school->name,
                    'sitting_name' => $student->roomAssignments->firstWhere('ends_at', null)?->room?->sitting?->name ?? '-',
                    'room_name' => $student->roomAssignments->firstWhere('ends_at', null)?->room?->name ?? '-',
                    'username' => $username,
                    'password' => $plainPassword,
                ];
            }

            $batch = CredentialIssuanceBatch::query()->create([
                'exam_id' => $exam->id,
                'batch_code' => 'CRD-'.Str::upper(Str::random(8)),
                'created_by' => $actor->id,
                'printed_at' => now(),
                'recipient_count' => count($cards),
                'notes' => $notes,
            ]);

            return [
                'batch' => $batch,
                'cards' => $cards,
            ];
        });
    }

    /** Return persistent printable cards for all issued participants in an exam. */
    public function cardsForExam(Exam $exam): array
    {
        return ExamAssignment::query()->with(['student.schoolClass', 'student.roomAssignments.room.sitting', 'exam.school', 'exam'])
            ->where('exam_id', $exam->id)->orderBy('id')->get()
            ->map(fn (ExamAssignment $assignment): array => [
                'assignment_id' => $assignment->id,
                'student_name' => $assignment->student->name,
                'nisn' => $assignment->student->nisn,
                'student_number' => $assignment->student->student_number,
                'class_name' => $assignment->student->schoolClass->name ?? '-',
                'exam_code' => $assignment->exam->code,
                'exam_title' => $assignment->exam->title,
                'school_name' => $assignment->exam->school->name,
                'sitting_name' => $assignment->student->roomAssignments->firstWhere('ends_at', null)?->room?->sitting?->name ?? '-',
                'room_name' => $assignment->student->roomAssignments->firstWhere('ends_at', null)?->room?->name ?? '-',
                'username' => $assignment->username,
                'password' => $assignment->printable_password ? Crypt::decryptString($assignment->printable_password) : null,
            ])->all();
    }

    /**
     * Reset a participant's password, invalidating the previous password.
     *
     * @return array<string, mixed>
     */
    public function resetPassword(ExamAssignment $assignment, User $actor, ?string $reason = null): array
    {
        $plainPassword = $this->generatePlainPassword();

        DB::transaction(function () use ($assignment, $actor, $plainPassword, $reason): void {
            $assignment->update([
                'password' => $plainPassword,
                'printable_password' => Crypt::encryptString($plainPassword),
                'password_changed_at' => now(),
                'issued_by' => $actor->id,
            ]);

            $this->audit->log(
                eventType: ExamEventType::CredentialReset,
                examAssignmentId: $assignment->id,
                actorUserId: $actor->id,
                reason: $reason ?? 'Reset kredensial peserta',
            );
        });

        $assignment->loadMissing(['exam.school', 'exam', 'student.schoolClass', 'student.roomAssignments.room.sitting']);

        return [
            'assignment_id' => $assignment->id,
            'student_name' => $assignment->student->name,
            'nisn' => $assignment->student->nisn,
            'student_number' => $assignment->student->student_number,
            'class_name' => $assignment->student->schoolClass->name ?? '-',
            'exam_code' => $assignment->exam->code,
            'exam_title' => $assignment->exam->title,
            'school_name' => $assignment->exam->school->name,
            'sitting_name' => $assignment->student->roomAssignments->firstWhere('ends_at', null)?->room?->sitting?->name ?? '-',
            'room_name' => $assignment->student->roomAssignments->firstWhere('ends_at', null)?->room?->name ?? '-',
            'username' => $assignment->username,
            'password' => $plainPassword,
        ];
    }

    protected function generateUniqueUsername(Exam $exam, Student $student): string
    {
        $prefix = Str::lower(preg_replace('/[^a-zA-Z0-9]/', '', $exam->code) ?: 'satu');
        $identifier = $student->nisn ?: $student->student_number ?: (string) $student->id;
        $cleanIdentifier = Str::lower(preg_replace('/[^a-zA-Z0-9]/', '', $identifier) ?: (string) $student->id);
        $base = Str::limit($prefix.'_'.$cleanIdentifier, 68, '');
        $candidate = $base;

        while (ExamAssignment::query()->where('username', $candidate)->exists()) {
            $candidate = $base.'_'.Str::lower(Str::random(4));
        }

        return $candidate;
    }

    protected function generatePlainPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $result = '';

        for ($i = 0; $i < 8; $i++) {
            $result .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $result;
    }
}
