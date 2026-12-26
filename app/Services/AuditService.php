<?php

namespace App\Services;

use App\Enums\ExamEventType;
use App\Models\ExamSessionEvent;

class AuditService
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function log(
        ExamEventType $eventType,
        ?int $studentExamAttemptId = null,
        ?int $examAssignmentId = null,
        ?int $actorUserId = null,
        ?string $reason = null,
        ?array $metadata = null,
    ): ExamSessionEvent {
        return ExamSessionEvent::query()->create([
            'student_exam_attempt_id' => $studentExamAttemptId,
            'exam_assignment_id' => $examAssignmentId,
            'actor_user_id' => $actorUserId,
            'event_type' => $eventType->value,
            'occurred_at' => now(),
            'reason' => $reason,
            'metadata' => $metadata,
        ]);
    }
}
