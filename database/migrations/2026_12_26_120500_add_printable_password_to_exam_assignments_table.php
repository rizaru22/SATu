<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_assignments', function (Blueprint $table): void {
            $table->text('printable_password')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('exam_assignments', function (Blueprint $table): void {
            $table->dropColumn('printable_password');
        });
    }
};
