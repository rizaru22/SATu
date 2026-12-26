<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_exam_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_assignment_id')->constrained('exam_assignments')->restrictOnDelete();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->restrictOnDelete();
            $table->foreignId('room_student_assignment_id')->nullable()->constrained('room_student_assignments')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('tab_switch_count')->default(0);
            $table->string('status', 20)->default('not_started')->index();
            $table->decimal('score_total', 10, 2)->nullable();
            $table->timestamps();

            $table->unique(['exam_assignment_id', 'exam_subject_id']);
        });

        Schema::create('attempt_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_exam_attempt_id')->constrained('student_exam_attempts')->restrictOnDelete();
            $table->foreignId('source_question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->json('question_snapshot');
            $table->unsignedInteger('position');
            $table->decimal('score_weight_snapshot', 8, 2);
            $table->timestamps();

            $table->unique(['student_exam_attempt_id', 'position']);
        });

        Schema::create('answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attempt_question_id')->unique()->constrained('attempt_questions')->restrictOnDelete();
            $table->json('answer_payload')->nullable();
            $table->timestamp('saved_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('grading_status', 20)->default('pending')->index();
            $table->decimal('score_awarded', 8, 2)->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_session_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_exam_attempt_id')->nullable()->constrained('student_exam_attempts')->nullOnDelete();
            $table->foreignId('exam_assignment_id')->nullable()->constrained('exam_assignments')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 60)->index();
            $table->timestamp('occurred_at')->index();
            $table->json('metadata')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_session_events');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('attempt_questions');
        Schema::dropIfExists('student_exam_attempts');
    }
};
