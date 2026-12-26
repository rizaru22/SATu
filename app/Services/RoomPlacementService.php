<?php

namespace App\Services;

use App\Enums\ExamEventType;
use App\Models\ExamRoom;
use App\Models\RoomStudentAssignment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomPlacementService
{
    public function __construct(public AuditService $audit) {}

    /**
     * Assign or move a student to an exam room while preserving placement history.
     */
    public function assignOrMoveStudent(
        Student $student,
        ExamRoom $targetRoom,
        User $actor,
        ?string $reason = null,
    ): RoomStudentAssignment {
        $targetRoom->loadMissing('sitting.exam');

        if ($student->school_id !== $targetRoom->sitting->exam->school_id) {
            throw ValidationException::withMessages([
                'exam_room_id' => 'Sekolah siswa tidak sesuai dengan sekolah ruang ujian.',
            ]);
        }

        if ($targetRoom->capacity !== null) {
            $occupiedCount = RoomStudentAssignment::query()
                ->where('exam_room_id', $targetRoom->id)
                ->whereNull('ends_at')
                ->where('student_id', '!=', $student->id)
                ->count();

            if ($occupiedCount >= $targetRoom->capacity) {
                throw ValidationException::withMessages([
                    'exam_room_id' => 'Kapasitas ruang tujuan sudah penuh.',
                ]);
            }
        }

        return DB::transaction(function () use ($student, $targetRoom, $actor, $reason): RoomStudentAssignment {
            $now = now();

            $activePlacements = RoomStudentAssignment::query()
                ->where('student_id', $student->id)
                ->whereNull('ends_at')
                ->whereHas('room.sitting', fn ($q) => $q->where('exam_id', $targetRoom->sitting->exam_id))
                ->lockForUpdate()
                ->get();

            $previousRoomId = $activePlacements->first()?->exam_room_id;

            foreach ($activePlacements as $placement) {
                $placement->update(['ends_at' => $now]);
            }

            $newPlacement = RoomStudentAssignment::query()->create([
                'student_id' => $student->id,
                'exam_room_id' => $targetRoom->id,
                'assigned_by' => $actor->id,
                'starts_at' => $now,
                'ends_at' => null,
                'reason' => $reason,
            ]);

            $this->audit->log(
                eventType: ExamEventType::RoomAssigned,
                actorUserId: $actor->id,
                reason: $reason,
                metadata: [
                    'student_id' => $student->id,
                    'previous_room_id' => $previousRoomId,
                    'new_room_id' => $targetRoom->id,
                ],
            );

            return $newPlacement;
        });
    }
    /** @param \Illuminate\Support\Collection<int, Student> $students */
    public function assignManyToRoom(\Illuminate\Support\Collection $students, ExamRoom $room, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($students, $room, $actor, $reason): void {
            foreach ($students as $student) {
                $this->assignOrMoveStudent($student, $room, $actor, $reason);
            }
        });
    }

}
