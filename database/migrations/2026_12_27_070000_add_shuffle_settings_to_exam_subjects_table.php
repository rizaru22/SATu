<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_subjects', function (Blueprint $table): void {
            $table->boolean('shuffle_questions')->default(true)->after('duration_minutes');
            $table->boolean('shuffle_options')->default(true)->after('shuffle_questions');
        });
    }

    public function down(): void
    {
        Schema::table('exam_subjects', function (Blueprint $table): void {
            $table->dropColumn(['shuffle_questions', 'shuffle_options']);
        });
    }
};
