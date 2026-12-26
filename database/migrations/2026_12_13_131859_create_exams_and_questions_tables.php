<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('title');
            $table->string('academic_year', 20);
            $table->string('period', 50)->nullable();
            $table->unsignedTinyInteger('tab_switch_limit')->default(2);
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'code']);
            $table->index('code');
        });

        Schema::create('exam_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('results_published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_id', 'subject_id']);
            $table->index(['starts_at', 'ends_at']);
        });

        Schema::create('exam_class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['exam_subject_id', 'class_id']);
        });

        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->restrictOnDelete();
            $table->string('type', 30);
            $table->longText('prompt');
            $table->json('options')->nullable();
            $table->json('answer_key')->nullable();
            $table->json('accepted_answers')->nullable();
            $table->decimal('score_weight', 8, 2)->default(1);
            $table->unsignedInteger('position')->nullable();
            $table->foreignId('copied_from_question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['exam_subject_id', 'status', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exam_class_subjects');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
    }
};
