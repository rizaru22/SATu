<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sittings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->unique(['exam_id', 'code']);
        });

        Schema::create('exam_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_sitting_id')->constrained('exam_sittings')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->unsignedInteger('capacity')->nullable();
            $table->foreignId('proctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_sitting_id', 'code']);
        });

        Schema::create('room_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_room_id')->constrained('exam_rooms')->restrictOnDelete();
            $table->string('token_hash', 255);
            $table->timestamp('starts_at');
            $table->timestamp('expires_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['exam_room_id', 'revoked_at', 'expires_at']);
        });

        Schema::create('room_student_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('exam_room_id')->constrained('exam_rooms')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'ends_at']);
            $table->index(['exam_room_id', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_student_assignments');
        Schema::dropIfExists('room_tokens');
        Schema::dropIfExists('exam_rooms');
        Schema::dropIfExists('exam_sittings');
    }
};
