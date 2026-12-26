<?php

namespace Database\Seeders;

use App\Enums\ExamStatus;
use App\Enums\QuestionType;
use App\Enums\RecordStatus;
use App\Enums\RoleName;
use App\Models\Exam;
use App\Models\ExamRoom;
use App\Models\ExamSitting;
use App\Models\ExamSubject;
use App\Models\Question;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $superAdminEmail = env('SATU_SUPER_ADMIN_EMAIL', 'superadmin@satu.sch.id');
        $superAdminPassword = env('SATU_SUPER_ADMIN_PASSWORD');

        if (! $superAdminPassword && app()->environment(['local', 'testing'])) {
            $superAdminPassword = 'password';
        }

        if (! $superAdminPassword) {
            throw new \\RuntimeException('Set SATU_SUPER_ADMIN_PASSWORD before running DatabaseSeeder outside local/testing.');
        }

        $superAdmin = User::query()->firstOrNew(['email' => $superAdminEmail]);
        $isNewSuperAdmin = ! $superAdmin->exists;
        $superAdmin->forceFill([
            'school_id' => null,
            'name' => 'Super Administrator SATu',
            'email_verified_at' => $superAdmin->email_verified_at ?? now(),
            'status' => RecordStatus::Active->value,
        ]);
        if ($isNewSuperAdmin || env('SATU_SUPER_ADMIN_PASSWORD')) {
            $superAdmin->password = $superAdminPassword;
        }
        $superAdmin->save();

        $school = School::query()->firstOrCreate(
            ['code' => 'SMAN1-SATU'],
            [
                'name' => 'SMA Negeri 1 Nusantara',
                'timezone' => 'Asia/Jakarta',
                'status' => RecordStatus::Active->value,
            ],
        );

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@satu.sch.id'],
            [
                'school_id' => $school->id,
                'name' => 'Administrator SATu',
                'password' => 'password',
                'email_verified_at' => now(),
                'status' => RecordStatus::Active->value,
            ],
        );

        $teacher = User::query()->firstOrCreate(
            ['email' => 'guru@satu.sch.id'],
            [
                'school_id' => $school->id,
                'name' => 'Guru Matematika',
                'password' => 'password',
                'email_verified_at' => now(),
                'status' => RecordStatus::Active->value,
            ],
        );

        $proctor = User::query()->firstOrCreate(
            ['email' => 'proktor@satu.sch.id'],
            [
                'school_id' => $school->id,
                'name' => 'Pengawas Ruang 1',
                'password' => 'password',
                'email_verified_at' => now(),
                'status' => RecordStatus::Active->value,
            ],
        );

        $roles = Role::query()->pluck('id', 'name');
        $superAdmin->roles()->syncWithoutDetaching([$roles[RoleName::SuperAdmin->value]]);\n        $admin->roles()->syncWithoutDetaching([$roles[RoleName::Admin->value]]);
        $teacher->roles()->syncWithoutDetaching([$roles[RoleName::Teacher->value]]);
        $proctor->roles()->syncWithoutDetaching([$roles[RoleName::Proctor->value]]);

        $class = SchoolClass::query()->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'X-IPA-1'],
            [
                'name' => 'X IPA 1',
                'grade_level' => '10',
                'status' => RecordStatus::Active->value,
            ],
        );

        $subject = Subject::query()->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'MTK'],
            [
                'name' => 'Matematika',
                'status' => RecordStatus::Active->value,
            ],
        );

        Student::query()->firstOrCreate(
            ['school_id' => $school->id, 'nisn' => '0012345678'],
            [
                'class_id' => $class->id,
                'student_number' => '2026001',
                'name' => 'Budi Santoso',
                'status' => RecordStatus::Active->value,
            ],
        );

        $exam = Exam::query()->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'SAS-2026'],
            [
                'title' => 'Sumatif Akhir Semester Ganjil 2026',
                'academic_year' => '2026/2027',
                'period' => 'Ganjil',
                'tab_switch_limit' => 2,
                'status' => ExamStatus::Active->value,
                'created_by' => $admin->id,
            ],
        );

        $examSubject = ExamSubject::query()->firstOrCreate(
            ['exam_id' => $exam->id, 'subject_id' => $subject->id],
            [
                'teacher_id' => $teacher->id,
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addHours(6),
                'duration_minutes' => 90,
                'status' => ExamStatus::Active->value,
            ],
        );
        $examSubject->classes()->syncWithoutDetaching([$class->id]);

        if ($examSubject->questions()->count() === 0) {
            Question::query()->create([
                'exam_subject_id' => $examSubject->id,
                'type' => QuestionType::MultipleChoice->value,
                'prompt' => 'Berapakah hasil dari 12 × 4?',
                'options' => [
                    ['key' => 'A', 'label' => '36'],
                    ['key' => 'B', 'label' => '48'],
                    ['key' => 'C', 'label' => '52'],
                    ['key' => 'D', 'label' => '64'],
                ],
                'answer_key' => ['key' => 'B'],
                'score_weight' => '50.00',
                'position' => 1,
                'status' => RecordStatus::Active->value,
            ]);

            Question::query()->create([
                'exam_subject_id' => $examSubject->id,
                'type' => QuestionType::ShortAnswer->value,
                'prompt' => 'Sebutkan ibu kota Indonesia saat ini.',
                'options' => null,
                'answer_key' => ['text' => 'Jakarta'],
                'accepted_answers' => ['DKI Jakarta'],
                'score_weight' => '50.00',
                'position' => 2,
                'status' => RecordStatus::Active->value,
            ]);
        }

        $sitting = ExamSitting::query()->firstOrCreate(
            ['exam_id' => $exam->id, 'code' => 'SESI-1'],
            [
                'name' => 'Sesi Pagi',
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addHours(6),
                'status' => RecordStatus::Active->value,
            ],
        );

        ExamRoom::query()->firstOrCreate(
            ['exam_sitting_id' => $sitting->id, 'code' => 'LAB-1'],
            [
                'name' => 'Laboratorium Komputer 1',
                'capacity' => 36,
                'proctor_id' => $proctor->id,
            ],
        );
    }
}
