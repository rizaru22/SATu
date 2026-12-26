<?php

namespace App\Services;

use App\Enums\ExamEventType;
use App\Enums\ImportEntityType;
use App\Enums\ImportStatus;
use App\Enums\RecordStatus;
use App\Enums\RoleName;
use App\Models\ImportBatch;
use App\Models\ImportRowError;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CsvImportService
{
    public function __construct(public AuditService $audit) {}

    /**
     * Parse and validate a UTF-8 CSV string without writing any domain records yet.
     *
     * @return array{
     *     batch: ImportBatch,
     *     valid_rows: list<array<string, string>>,
     *     errors: list<array{row_number: int, row_code: string|null, message: string}>
     * }
     */
    public function validateAndPreview(
        School $school,
        ImportEntityType $entityType,
        string $fileName,
        string $csvContent,
        User $actor,
        ?SchoolClass $targetClass = null,
    ): array {
        $cleanContent = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;

        if (! mb_check_encoding($cleanContent, 'UTF-8')) {
            throw ValidationException::withMessages([
                'csvFile' => 'Berkas CSV wajib menggunakan encoding UTF-8.',
            ]);
        }

        $lines = preg_split("/\r\n|\n|\r/", trim($cleanContent)) ?: [];
        $lines = array_values(array_filter($lines, fn (string $line): bool => trim($line) !== ''));

        if ($lines === []) {
            throw ValidationException::withMessages([
                'csvFile' => 'Berkas CSV kosong.',
            ]);
        }

        $header = array_map(fn (?string $col): string => trim((string) $col), str_getcsv($lines[0]));
        $expected = $entityType->expectedHeaders();

        if ($entityType === ImportEntityType::Students && $targetClass !== null) {
            abort_unless($targetClass->school_id === $school->id, 403);
            $expected = array_values(array_diff($expected, ['class_code']));
        }

        if ($header !== $expected) {
            throw ValidationException::withMessages([
                'csvFile' => 'Header CSV tidak sesuai. Harus: '.implode(', ', $expected),
            ]);
        }

        $validRows = [];
        $errors = [];
        $seenCodes = [];
        $seenNisn = [];
        $seenStudentNumbers = [];

        $existingClasses = SchoolClass::query()
            ->where('school_id', $school->id)
            ->pluck('id', 'code')
            ->all();

        foreach (array_slice($lines, 1) as $index => $line) {
            $rowNumber = $index + 2;
            $cells = str_getcsv($line);

            if (count($cells) !== count($expected)) {
                $errors[] = [
                    'row_number' => $rowNumber,
                    'row_code' => null,
                    'message' => 'Jumlah kolom tidak sesuai dengan header.',
                ];

                continue;
            }

            /** @var array<string, string> $row */
            $row = [];

            foreach ($expected as $colIndex => $colName) {
                $row[$colName] = trim((string) ($cells[$colIndex] ?? ''));
            }

            if ($entityType === ImportEntityType::Students && $targetClass !== null) {
                $row['class_code'] = $targetClass->code;
            }

            $rowError = $this->validateRow(
                $school,
                $entityType,
                $row,
                $existingClasses,
                $seenCodes,
                $seenNisn,
                $seenStudentNumbers,
            );

            if ($rowError !== null) {
                $errors[] = [
                    'row_number' => $rowNumber,
                    'row_code' => $row['code'] ?? $row['nisn'] ?? $row['email'] ?? null,
                    'message' => $rowError,
                ];

                continue;
            }

            $validRows[] = $row;
        }

        $totalRows = count($lines) - 1;
        $status = $errors === [] ? ImportStatus::Validated : ImportStatus::Failed;

        $batch = DB::transaction(function () use ($school, $entityType, $fileName, $status, $totalRows, $validRows, $errors, $actor): ImportBatch {
            $created = ImportBatch::query()->create([
                'school_id' => $school->id,
                'entity_type' => $entityType->value,
                'file_name' => $fileName,
                'status' => $status->value,
                'total_rows' => $totalRows,
                'valid_rows' => count($validRows),
                'invalid_rows' => count($errors),
                'created_by' => $actor->id,
            ]);

            foreach ($errors as $error) {
                ImportRowError::query()->create([
                    'import_batch_id' => $created->id,
                    'row_number' => $error['row_number'],
                    'row_code' => $error['row_code'],
                    'message' => $error['message'],
                ]);
            }

            return $created;
        });

        return [
            'batch' => $batch,
            'valid_rows' => $validRows,
            'errors' => $errors,
        ];
    }

    /**
     * Commit validated rows inside a transaction.
     *
     * @param  list<array<string, string>>  $validRows
     */
    public function commitBatch(ImportBatch $batch, array $validRows, User $actor): ImportBatch
    {
        if ($batch->invalid_rows > 0 || $batch->status !== ImportStatus::Validated) {
            throw ValidationException::withMessages([
                'csvFile' => 'Batch masih memiliki kesalahan validasi atau belum siap diimpor.',
            ]);
        }

        return DB::transaction(function () use ($batch, $validRows, $actor): ImportBatch {
            foreach ($validRows as $row) {
                match ($batch->entity_type) {
                    ImportEntityType::Schools => School::query()->updateOrCreate(
                        ['code' => $row['code']],
                        [
                            'name' => $row['name'],
                            'timezone' => $row['timezone'] !== '' ? $row['timezone'] : 'Asia/Jakarta',
                            'status' => $row['status'] !== '' ? $row['status'] : RecordStatus::Active->value,
                        ],
                    ),
                    ImportEntityType::Classes => SchoolClass::query()->updateOrCreate(
                        ['school_id' => $batch->school_id, 'code' => $row['code']],
                        [
                            'name' => $row['name'],
                            'grade_level' => $row['grade_level'] !== '' ? $row['grade_level'] : null,
                            'status' => $row['status'] !== '' ? $row['status'] : RecordStatus::Active->value,
                        ],
                    ),
                    ImportEntityType::Subjects => Subject::query()->updateOrCreate(
                        ['school_id' => $batch->school_id, 'code' => $row['code']],
                        [
                            'name' => $row['name'],
                            'status' => $row['status'] !== '' ? $row['status'] : RecordStatus::Active->value,
                        ],
                    ),
                    ImportEntityType::Students => $this->upsertStudent($batch->school_id, $row),
                    ImportEntityType::Staff => $this->upsertStaff($batch->school_id, $row),
                };
            }

            $batch->update([
                'status' => ImportStatus::Completed->value,
                'completed_at' => now(),
            ]);

            $this->audit->log(
                eventType: ExamEventType::CsvImported,
                actorUserId: $actor->id,
                metadata: [
                    'import_batch_id' => $batch->id,
                    'entity_type' => $batch->entity_type->value,
                    'valid_rows' => $batch->valid_rows,
                ],
            );

            return $batch->refresh();
        });
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, int>  $existingClasses
     * @param  array<string, bool>  $seenCodes
     * @param  array<string, bool>  $seenNisn
     * @param  array<string, bool>  $seenStudentNumbers
     */
    protected function validateRow(
        School $school,
        ImportEntityType $entityType,
        array $row,
        array $existingClasses,
        array &$seenCodes,
        array &$seenNisn,
        array &$seenStudentNumbers,
    ): ?string {
        $status = $row['status'] !== '' ? $row['status'] : RecordStatus::Active->value;

        if (! in_array($status, [RecordStatus::Active->value, RecordStatus::Inactive->value], true)) {
            return 'Status harus active atau inactive.';
        }

        if (in_array($entityType, [ImportEntityType::Schools, ImportEntityType::Classes, ImportEntityType::Subjects], true)) {
            if ($row['code'] === '' || $row['name'] === '') {
                return 'Kolom code dan name wajib diisi.';
            }

            if (isset($seenCodes[$row['code']])) {
                return "Kode duplikat di file: {$row['code']}.";
            }
            $seenCodes[$row['code']] = true;

            return null;
        }

        if ($entityType === ImportEntityType::Students) {
            if ($row['name'] === '') {
                return 'Nama siswa wajib diisi.';
            }

            if ($row['nisn'] === '' && $row['student_number'] === '') {
                return 'Minimal salah satu dari nisn atau student_number harus diisi.';
            }

            if ($row['nisn'] !== '') {
                if (isset($seenNisn[$row['nisn']])) {
                    return "NISN duplikat di file: {$row['nisn']}.";
                }
                $seenNisn[$row['nisn']] = true;
            }

            if ($row['student_number'] !== '') {
                if (isset($seenStudentNumbers[$row['student_number']])) {
                    return "Nomor induk duplikat di file: {$row['student_number']}.";
                }
                $seenStudentNumbers[$row['student_number']] = true;
            }

            if ($row['class_code'] !== '' && ! isset($existingClasses[$row['class_code']])) {
                return "Kelas dengan kode {$row['class_code']} tidak ditemukan di sekolah ini.";
            }

            return null;
        }

        // Staff
        if ($row['name'] === '' || ! filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Nama wajib diisi dan email harus valid.';
        }

        $emailKey = Str::lower($row['email']);

        if (isset($seenCodes[$emailKey])) {
            return "Email duplikat di file: {$row['email']}.";
        }
        $seenCodes[$emailKey] = true;

        $allowedRoles = array_map(fn (RoleName $r): string => $r->value, RoleName::cases());

        if (! in_array($row['role_code'], $allowedRoles, true)) {
            return 'role_code harus salah satu dari: '.implode(', ', $allowedRoles).'.';
        }

        return null;
    }

    /**
     * @param  array<string, string>  $row
     */
    protected function upsertStudent(int $schoolId, array $row): void
    {
        $classId = null;

        if ($row['class_code'] !== '') {
            $classId = SchoolClass::query()
                ->where('school_id', $schoolId)
                ->where('code', $row['class_code'])
                ->value('id');
        }

        $nisn = $row['nisn'] !== '' ? $row['nisn'] : null;
        $studentNumber = $row['student_number'] !== '' ? $row['student_number'] : null;

        $existing = null;

        if ($nisn !== null) {
            $existing = Student::query()
                ->where('school_id', $schoolId)
                ->where('nisn', $nisn)
                ->first();
        }

        if ($existing === null && $studentNumber !== null) {
            $existing = Student::query()
                ->where('school_id', $schoolId)
                ->where('student_number', $studentNumber)
                ->first();
        }

        $payload = [
            'school_id' => $schoolId,
            'class_id' => $classId,
            'nisn' => $nisn,
            'student_number' => $studentNumber,
            'name' => $row['name'],
            'status' => $row['status'] !== '' ? $row['status'] : RecordStatus::Active->value,
        ];

        if ($existing !== null) {
            $existing->update($payload);

            return;
        }

        Student::query()->create($payload);
    }

    /**
     * @param  array<string, string>  $row
     */
    protected function upsertStaff(int $schoolId, array $row): void
    {
        $email = Str::lower($row['email']);
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = User::query()->create([
                'school_id' => $schoolId,
                'name' => $row['name'],
                'email' => $email,
                'password' => Str::random(32),
                'status' => $row['status'] !== '' ? $row['status'] : RecordStatus::Active->value,
            ]);
        } else {
            $user->update([
                'school_id' => $schoolId,
                'name' => $row['name'],
                'status' => $row['status'] !== '' ? $row['status'] : RecordStatus::Active->value,
            ]);
        }

        $role = Role::query()->where('name', $row['role_code'])->first();

        if ($role !== null) {
            $user->roles()->syncWithoutDetaching([$role->id]);
        }
    }
}
