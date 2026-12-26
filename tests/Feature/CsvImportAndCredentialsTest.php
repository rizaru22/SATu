<?php

use App\Enums\ImportEntityType;
use App\Enums\ImportStatus;
use App\Models\Exam;
use App\Models\ExamRoom;
use App\Models\ExamSitting;
use App\Models\RoomStudentAssignment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\CredentialIssuanceService;
use App\Services\CsvImportService;
use Illuminate\Support\Facades\Hash;

test('csv import previews validation errors without writing data and commits when valid', function () {
    $school = School::factory()->create();
    SchoolClass::factory()->create(['school_id' => $school->id, 'code' => 'X-IPA-1']);
    $admin = User::factory()->create(['school_id' => $school->id]);

    $importService = app(CsvImportService::class);

    $invalidCsv = "nisn,student_number,name,class_code,status\n"
        ."0011223344,1001,Andi Wijaya,KELAS-TIDAK-ADA,active\n";

    $failedPreview = $importService->validateAndPreview(
        $school,
        ImportEntityType::Students,
        'siswa-invalid.csv',
        $invalidCsv,
        $admin,
    );

    expect($failedPreview['batch']->status)->toBe(ImportStatus::Failed);
    expect($failedPreview['errors'])->toHaveCount(1);
    expect(Student::query()->count())->toBe(0);

    $validCsv = "nisn,student_number,name,class_code,status\n"
        ."0011223344,1001,Andi Wijaya,X-IPA-1,active\n"
        ."0011223345,1002,Rina Putri,X-IPA-1,active\n";

    $validPreview = $importService->validateAndPreview(
        $school,
        ImportEntityType::Students,
        'siswa-valid.csv',
        $validCsv,
        $admin,
    );

    expect($validPreview['batch']->status)->toBe(ImportStatus::Validated);
    expect(Student::query()->count())->toBe(0); // Nothing committed yet

    $committed = $importService->commitBatch($validPreview['batch'], $validPreview['valid_rows'], $admin);

    expect($committed->status)->toBe(ImportStatus::Completed);
    expect(Student::query()->count())->toBe(2);
});

test('student CSV import can target a selected class without requiring class code in the file', function () {
    $school = School::factory()->create();
    $class = SchoolClass::factory()->create([
        'school_id' => $school->id,
        'code' => 'XI-RPL-1',
        'name' => 'XI RPL 1',
    ]);
    $admin = User::factory()->create(['school_id' => $school->id]);

    $csv = "nisn,student_number,name,status\n"
        ."0011223344,1001,Andi Wijaya,active\n"
        ."0011223345,1002,Rina Putri,active\n";

    $preview = app(CsvImportService::class)->validateAndPreview(
        $school,
        ImportEntityType::Students,
        'siswa-xi-rpl-1.csv',
        $csv,
        $admin,
        $class,
    );

    expect($preview['errors'])->toBe([]);
    expect($preview['valid_rows'])->toHaveCount(2);
    expect($preview['valid_rows'][0]['class_code'])->toBe('XI-RPL-1');

    app(CsvImportService::class)->commitBatch($preview['batch'], $preview['valid_rows'], $admin);

    expect(Student::query()->where('school_id', $school->id)->where('class_id', $class->id)->count())->toBe(2);
});

test('school CSV import creates and updates school master records', function () {
    $school = School::factory()->create();
    $admin = User::factory()->create(['school_id' => $school->id]);

    $csv = "code,name,timezone,status\n"
        ."SMK-TEST,SMK Contoh,Asia/Jakarta,active\n";

    $preview = app(CsvImportService::class)->validateAndPreview(
        $school,
        ImportEntityType::Schools,
        'sekolah.csv',
        $csv,
        $admin,
    );

    expect($preview['errors'])->toBe([]);

    app(CsvImportService::class)->commitBatch($preview['batch'], $preview['valid_rows'], $admin);

    expect(School::query()->where('code', 'SMK-TEST')->value('name'))->toBe('SMK Contoh');
});

test('credential issuance hashes passwords and reset invalidates previous password', function () {
    $school = School::factory()->create();
    $admin = User::factory()->create(['school_id' => $school->id]);
    $class = SchoolClass::factory()->create(['school_id' => $school->id]);
    $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id]);
    $newStudent = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id]);
    $exam = Exam::factory()->create(['school_id' => $school->id, 'created_by' => $admin->id]);
    $sitting = ExamSitting::factory()->create(['exam_id' => $exam->id]);
    $room = ExamRoom::factory()->create(['exam_sitting_id' => $sitting->id, 'capacity' => 10]);
    RoomStudentAssignment::query()->create([
        'student_id' => $student->id,
        'exam_room_id' => $room->id,
        'assigned_by' => $admin->id,
        'starts_at' => now(),
    ]);

    $service = app(CredentialIssuanceService::class);
    $issued = $service->issueForExam($exam, $admin);

    expect($issued['cards'])->toHaveCount(1);
    expect($issued['batch']->recipient_count)->toBe(1);

    $card = $issued['cards'][0];
    $assignment = $exam->examAssignments()->firstOrFail();

    expect($assignment->password)->not->toBe($card['password']);
    expect($assignment->printable_password)->not->toBe($card['password']);
    expect($service->cardsForExam($exam)[0]['password'])->toBe($card['password']);
    expect(Hash::check($card['password'], $assignment->password))->toBeTrue();

    $resetCard = $service->resetPassword($assignment, $admin, 'Kartu hilang');
    $assignment->refresh();

    expect(Hash::check($card['password'], $assignment->password))->toBeFalse();
    expect(Hash::check($resetCard['password'], $assignment->password))->toBeTrue();
    expect($service->cardsForExam($exam)[0]['password'])->toBe($resetCard['password']);

    // Newly imported students without a room placement must not receive credentials.
    $unplacedIssue = $service->issueForExam($exam, $admin);
    expect($unplacedIssue['cards'])->toBe([]);

    RoomStudentAssignment::query()->create([
        'student_id' => $newStudent->id,
        'exam_room_id' => $room->id,
        'assigned_by' => $admin->id,
        'starts_at' => now(),
    ]);
    $incrementalIssue = $service->issueForExam($exam, $admin);
    expect($incrementalIssue['cards'])->toHaveCount(1);
    expect($service->cardsForExam($exam))->toHaveCount(2);
    expect($service->cardsForExam($exam)[0]['password'])->toBe($resetCard['password']);
});
