<?php

use App\Enums\ImportEntityType;
use App\Enums\ImportStatus;
use App\Models\Exam;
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

test('credential issuance hashes passwords and reset invalidates previous password', function () {
    $school = School::factory()->create();
    $admin = User::factory()->create(['school_id' => $school->id]);
    $class = SchoolClass::factory()->create(['school_id' => $school->id]);
    $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id]);
    $exam = Exam::factory()->create(['school_id' => $school->id, 'created_by' => $admin->id]);

    $service = app(CredentialIssuanceService::class);
    $issued = $service->issueForExam($exam, $admin);

    expect($issued['cards'])->toHaveCount(1);
    expect($issued['batch']->recipient_count)->toBe(1);

    $card = $issued['cards'][0];
    $assignment = $exam->examAssignments()->firstOrFail();

    expect($assignment->password)->not->toBe($card['password']);
    expect(Hash::check($card['password'], $assignment->password))->toBeTrue();

    $resetCard = $service->resetPassword($assignment, $admin, 'Kartu hilang');
    $assignment->refresh();

    expect(Hash::check($card['password'], $assignment->password))->toBeFalse();
    expect(Hash::check($resetCard['password'], $assignment->password))->toBeTrue();
});
