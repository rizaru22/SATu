<?php

namespace App\Livewire\Staff;

use App\Enums\ImportEntityType;
use App\Enums\RecordStatus;
use App\Models\ImportBatch;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use App\Services\CsvImportService;
use App\Services\DeleteSchoolService;
use Livewire\Component;

class MasterManager extends Component
{
    use WithFileUploads;

    public bool $importOpen = false;

    public ?TemporaryUploadedFile $importFile = null;

    public ?int $importTargetClassId = null;

    public ?int $importPreviewBatchId = null;

    public array $importPreviewRows = [];

    public array $importPreviewErrors = [];

    public string $tab = 'schools';

    public ?int $selectedSchoolId = null;

    // School form
    public string $schoolCode = '';

    public string $schoolName = '';

    public string $schoolTimezone = 'Asia/Jakarta';

    public ?int $editingSchoolId = null;

    // Class form
    public string $classCode = '';

    public string $className = '';

    public string $classGrade = '';

    public ?int $editingClassId = null;

    // Subject form
    public string $subjectCode = '';

    public string $subjectName = '';

    public ?int $editingSubjectId = null;

    // Student form
    public ?int $studentClassId = null;

    public string $studentNisn = '';

    public string $studentNumber = '';

    public string $studentName = '';

    public ?int $editingStudentId = null;

    protected function currentImportType(): ImportEntityType
    {
        return match ($this->tab) {
            'schools' => ImportEntityType::Schools,
            'classes' => ImportEntityType::Classes,
            'subjects' => ImportEntityType::Subjects,
            'students' => ImportEntityType::Students,
            default => abort(404),
        };
    }

    public function openImport(): void
    {
        $this->authorizeAdmin();
        if ($this->tab === 'schools') { $this->authorizeSuperAdmin(); }
        abort_unless(in_array($this->tab, ['schools', 'classes', 'subjects', 'students'], true), 404);
        $this->resetImport();
        $this->importOpen = true;
    }

    public function resetImport(): void
    {
        $this->reset(['importFile', 'importPreviewBatchId', 'importPreviewRows', 'importPreviewErrors']);
        $this->resetValidation();
    }

    public function downloadImportTemplate()
    {
        $this->authorizeAdmin();
        if ($this->tab === 'schools') { $this->authorizeSuperAdmin(); }
        $type = $this->currentImportType();
        $headers = $type->expectedHeaders();

        if ($type === ImportEntityType::Students && $this->importTargetClassId !== null) {
            $class = SchoolClass::query()->where('school_id', $this->selectedSchoolId)->findOrFail($this->importTargetClassId);
            $headers = array_values(array_diff($headers, ['class_code']));
            $fileName = 'template-siswa-'.$class->code.'.csv';
        } else {
            $fileName = 'template-'.$type->value.'.csv';
        }

        return response()->streamDownload(function () use ($headers): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers);
            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function previewImport(CsvImportService $importService): void
    {
        $this->authorizeAdmin();
        if ($this->tab === 'schools') { $this->authorizeSuperAdmin(); }
        $type = $this->currentImportType();

        $this->validate([
            'selectedSchoolId' => ['required', 'exists:schools,id'],
            'importFile' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'importTargetClassId' => [$type === ImportEntityType::Students ? 'required' : 'nullable', Rule::exists('classes', 'id')->where('school_id', $this->selectedSchoolId)],
        ]);

        $school = School::query()->findOrFail($this->selectedSchoolId);
        $targetClass = $type === ImportEntityType::Students
            ? SchoolClass::query()->where('school_id', $school->id)->findOrFail($this->importTargetClassId)
            : null;

        try {
            $result = $importService->validateAndPreview(
                school: $school,
                entityType: $type,
                fileName: $this->importFile->getClientOriginalName(),
                csvContent: (string) file_get_contents($this->importFile->getRealPath()),
                actor: auth()->user(),
                targetClass: $targetClass,
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->addError('importFile', $message);
                }
            }

            return;
        }

        $this->importPreviewBatchId = $result['batch']->id;
        $this->importPreviewRows = $result['valid_rows'];
        $this->importPreviewErrors = $result['errors'];
    }

    public function commitImport(CsvImportService $importService): void
    {
        $this->authorizeAdmin();
        if ($this->tab === 'schools') { $this->authorizeSuperAdmin(); }

        if ($this->importPreviewBatchId === null) {
            return;
        }

        $batch = ImportBatch::query()->where('school_id', $this->selectedSchoolId)->findOrFail($this->importPreviewBatchId);
        abort_unless($batch->entity_type === $this->currentImportType(), 403);

        try {
            $importService->commitBatch($batch, $this->importPreviewRows, auth()->user());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->addError('importFile', $message);
                }
            }

            return;
        }

        $this->resetImport();
        $this->importOpen = false;
        session()->flash('master_notice', 'Impor data berhasil dikonfirmasi dan disimpan.');
    }

    public function updatedTab(): void
    {
        $this->importOpen = false;
        $this->resetImport();
    }

    public function updatedImportFile(): void
    {
        $this->reset(['importPreviewBatchId', 'importPreviewRows', 'importPreviewErrors']);
    }

    public function updatedSelectedSchoolId(): void
    {
        $this->importTargetClassId = null;
        $this->resetImport();
    }

    public function updatedImportTargetClassId(): void
    {
        $this->resetImport();
    }

    public function mount(): void
    {
        $this->authorizeAdmin();
        $user = auth()->user();
        $this->selectedSchoolId = $user->school_id ?? School::query()->value('id');
    }

    public function saveSchool(): void
    {
        $this->authorizeSuperAdmin();
        $this->schoolCode = Str::upper(trim($this->schoolCode));
        $this->schoolName = trim($this->schoolName);

        $this->validate([
            'schoolCode' => ['required', 'string', 'max:50', Rule::unique('schools', 'code')->ignore($this->editingSchoolId)],
            'schoolName' => ['required', 'string', 'max:255'],
            'schoolTimezone' => ['required', 'string', 'max:64'],
        ]);

        if ($this->editingSchoolId) {
            $school = School::query()->findOrFail($this->editingSchoolId);
            $school->update([
                'code' => $this->schoolCode,
                'name' => $this->schoolName,
                'timezone' => $this->schoolTimezone,
            ]);
            $this->reset(['editingSchoolId', 'schoolCode', 'schoolName']);
            $this->schoolTimezone = 'Asia/Jakarta';
            session()->flash('master_notice', 'Data sekolah berhasil diperbarui.');

            return;
        }

        $school = School::query()->create([
            'code' => $this->schoolCode,
            'name' => $this->schoolName,
            'timezone' => $this->schoolTimezone,
            'status' => RecordStatus::Active->value,
        ]);

        $this->selectedSchoolId = $school->id;
        $this->reset(['schoolCode', 'schoolName']);
        session()->flash('master_notice', 'Sekolah berhasil ditambahkan.');
    }

    public function editSchool(int $schoolId): void
    {
        $this->authorizeSuperAdmin();
        $school = School::query()->findOrFail($schoolId);

        $this->editingSchoolId = $school->id;
        $this->schoolCode = $school->code;
        $this->schoolName = $school->name;
        $this->schoolTimezone = $school->timezone;
        $this->resetValidation();
    }

    public function cancelEditSchool(): void
    {
        $this->reset(['editingSchoolId', 'schoolCode', 'schoolName']);
        $this->schoolTimezone = 'Asia/Jakarta';
        $this->resetValidation();
    }

    public function toggleSchoolStatus(int $schoolId): void
    {
        $this->authorizeSuperAdmin();
        $school = School::query()->findOrFail($schoolId);
        $school->update([
            'status' => $school->status === RecordStatus::Active
                ? RecordStatus::Inactive->value
                : RecordStatus::Active->value,
        ]);

        session()->flash('master_notice', "Status sekolah {$school->name} berhasil diperbarui.");
    }

    public function deleteSchool(int $schoolId, DeleteSchoolService $deleteSchool): void
    {
        $this->authorizeSuperAdmin();
        $school = School::query()->findOrFail($schoolId);

        $schoolName = $school->name;
        $deleteSchool->delete($school);

        if ($this->selectedSchoolId === $schoolId) {
            $this->selectedSchoolId = School::query()->orderBy('name')->value('id');
            $this->reset([
                'editingClassId',
                'classCode',
                'className',
                'classGrade',
                'editingSubjectId',
                'subjectCode',
                'subjectName',
                'editingStudentId',
                'studentClassId',
                'studentNisn',
                'studentNumber',
                'studentName',
            ]);
            $this->resetImport();
            $this->importOpen = false;
        }

        if ($this->editingSchoolId === $schoolId) {
            $this->cancelEditSchool();
        }

        session()->flash('master_notice', "Sekolah {$schoolName} beserta seluruh data terkait berhasil dihapus secara permanen.");
    }

    public function saveClass(): void
    {
        $this->authorizeAdmin();
        $this->classCode = Str::upper(trim($this->classCode));
        $this->className = trim($this->className);

        $this->validate([
            'selectedSchoolId' => ['required', 'exists:schools,id'],
            'classCode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classes', 'code')->where('school_id', $this->selectedSchoolId)->ignore($this->editingClassId),
            ],
            'className' => ['required', 'string', 'max:255'],
            'classGrade' => ['nullable', 'string', 'max:30'],
        ]);

        if ($this->editingClassId) {
            $class = SchoolClass::query()
                ->where('school_id', $this->selectedSchoolId)
                ->findOrFail($this->editingClassId);
            $class->update([
                'code' => $this->classCode,
                'name' => $this->className,
                'grade_level' => trim($this->classGrade) !== '' ? trim($this->classGrade) : null,
            ]);
            $this->reset(['editingClassId', 'classCode', 'className', 'classGrade']);
            session()->flash('master_notice', 'Data kelas berhasil diperbarui.');

            return;
        }

        SchoolClass::query()->create([
            'school_id' => $this->selectedSchoolId,
            'code' => $this->classCode,
            'name' => $this->className,
            'grade_level' => trim($this->classGrade) !== '' ? trim($this->classGrade) : null,
            'status' => RecordStatus::Active->value,
        ]);

        $this->reset(['classCode', 'className', 'classGrade']);
        session()->flash('master_notice', 'Kelas berhasil ditambahkan.');
    }

    public function editClass(int $classId): void
    {
        $this->authorizeAdmin();
        $class = SchoolClass::query()
            ->where('school_id', $this->selectedSchoolId)
            ->findOrFail($classId);

        $this->editingClassId = $class->id;
        $this->classCode = $class->code;
        $this->className = $class->name;
        $this->classGrade = $class->grade_level ?? '';
        $this->resetValidation();
    }

    public function cancelEditClass(): void
    {
        $this->reset(['editingClassId', 'classCode', 'className', 'classGrade']);
        $this->resetValidation();
    }

    public function toggleClassStatus(int $classId): void
    {
        $this->authorizeAdmin();
        $class = SchoolClass::query()
            ->where('school_id', $this->selectedSchoolId)
            ->findOrFail($classId);

        $class->update([
            'status' => $class->status === RecordStatus::Active
                ? RecordStatus::Inactive->value
                : RecordStatus::Active->value,
        ]);

        session()->flash('master_notice', "Status kelas {$class->name} berhasil diperbarui.");
    }

    public function deleteClass(int $classId): void
    {
        $this->authorizeAdmin();
        $class = SchoolClass::query()
            ->where('school_id', $this->selectedSchoolId)
            ->findOrFail($classId);

        if ($class->students()->exists() || $class->examSubjects()->exists()) {
            session()->flash('master_notice', 'Kelas tidak dapat dihapus karena sudah memiliki siswa atau penugasan ujian. Nonaktifkan kelas jika tidak lagi digunakan.');

            return;
        }

        $class->delete();

        if ($this->editingClassId === $classId) {
            $this->cancelEditClass();
        }

        session()->flash('master_notice', 'Data kelas berhasil dihapus.');
    }

    public function saveSubject(): void
    {
        $this->authorizeAdmin();
        $this->subjectCode = Str::upper(trim($this->subjectCode));
        $this->subjectName = trim($this->subjectName);

        $this->validate([
            'selectedSchoolId' => ['required', 'exists:schools,id'],
            'subjectCode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('subjects', 'code')->where('school_id', $this->selectedSchoolId)->ignore($this->editingSubjectId),
            ],
            'subjectName' => ['required', 'string', 'max:255'],
        ]);

        if ($this->editingSubjectId) {
            $subject = Subject::query()->where('school_id', $this->selectedSchoolId)->findOrFail($this->editingSubjectId);
            $subject->update(['code' => $this->subjectCode, 'name' => $this->subjectName]);
            $this->reset(['editingSubjectId', 'subjectCode', 'subjectName']);
            session()->flash('master_notice', 'Mata pelajaran berhasil diperbarui.');

            return;
        }

        Subject::query()->create([
            'school_id' => $this->selectedSchoolId,
            'code' => $this->subjectCode,
            'name' => $this->subjectName,
            'status' => RecordStatus::Active->value,
        ]);

        $this->reset(['subjectCode', 'subjectName']);
        session()->flash('master_notice', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function editSubject(int $subjectId): void
    {
        $this->authorizeAdmin();
        $subject = Subject::query()->where('school_id', $this->selectedSchoolId)->findOrFail($subjectId);
        $this->editingSubjectId = $subject->id;
        $this->subjectCode = $subject->code;
        $this->subjectName = $subject->name;
        $this->resetValidation();
    }

    public function cancelEditSubject(): void
    {
        $this->reset(['editingSubjectId', 'subjectCode', 'subjectName']);
        $this->resetValidation();
    }

    public function toggleSubjectStatus(int $subjectId): void
    {
        $this->authorizeAdmin();
        $subject = Subject::query()->where('school_id', $this->selectedSchoolId)->findOrFail($subjectId);
        $subject->update([
            'status' => $subject->status === RecordStatus::Active
                ? RecordStatus::Inactive->value
                : RecordStatus::Active->value,
        ]);
        session()->flash('master_notice', "Status mata pelajaran {$subject->name} berhasil diperbarui.");
    }

    public function deleteSubject(int $subjectId): void
    {
        $this->authorizeAdmin();
        $subject = Subject::query()->where('school_id', $this->selectedSchoolId)->findOrFail($subjectId);
        if ($subject->examSubjects()->exists()) {
            session()->flash('master_notice', 'Mata pelajaran tidak dapat dihapus karena sudah digunakan dalam ujian. Nonaktifkan jika tidak lagi digunakan.');

            return;
        }

        $subject->delete();
        if ($this->editingSubjectId === $subjectId) {
            $this->cancelEditSubject();
        }
        session()->flash('master_notice', 'Mata pelajaran berhasil dihapus.');
    }

    public function saveStudent(): void
    {
        $this->authorizeAdmin();
        $this->studentNisn = trim($this->studentNisn);
        $this->studentNumber = trim($this->studentNumber);
        $this->studentName = trim($this->studentName);

        $this->validate([
            'selectedSchoolId' => ['required', 'exists:schools,id'],
            'studentClassId' => ['nullable', Rule::exists('classes', 'id')->where('school_id', $this->selectedSchoolId)],
            'studentNisn' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('students', 'nisn')->where('school_id', $this->selectedSchoolId)->ignore($this->editingStudentId),
            ],
            'studentNumber' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('students', 'student_number')->where('school_id', $this->selectedSchoolId)->ignore($this->editingStudentId),
            ],
            'studentName' => ['required', 'string', 'max:255'],
        ]);

        if ($this->studentNisn === '' && $this->studentNumber === '') {
            $this->addError('studentNisn', 'Minimal salah satu dari NISN atau Nomor Induk harus diisi.');

            return;
        }

        if ($this->editingStudentId) {
            $student = Student::query()->where('school_id', $this->selectedSchoolId)->findOrFail($this->editingStudentId);
            $student->update([
                'class_id' => $this->studentClassId,
                'nisn' => $this->studentNisn !== '' ? $this->studentNisn : null,
                'student_number' => $this->studentNumber !== '' ? $this->studentNumber : null,
                'name' => $this->studentName,
            ]);
            $this->reset(['editingStudentId', 'studentClassId', 'studentNisn', 'studentNumber', 'studentName']);
            session()->flash('master_notice', 'Data siswa berhasil diperbarui.');

            return;
        }

        Student::query()->create([
            'school_id' => $this->selectedSchoolId,
            'class_id' => $this->studentClassId,
            'nisn' => $this->studentNisn !== '' ? $this->studentNisn : null,
            'student_number' => $this->studentNumber !== '' ? $this->studentNumber : null,
            'name' => $this->studentName,
            'status' => RecordStatus::Active->value,
        ]);

        $this->reset(['studentNisn', 'studentNumber', 'studentName']);
        session()->flash('master_notice', 'Siswa berhasil ditambahkan.');
    }

    public function editStudent(int $studentId): void
    {
        $this->authorizeAdmin();
        $student = Student::query()->where('school_id', $this->selectedSchoolId)->findOrFail($studentId);
        $this->editingStudentId = $student->id;
        $this->studentClassId = $student->class_id;
        $this->studentNisn = $student->nisn ?? '';
        $this->studentNumber = $student->student_number ?? '';
        $this->studentName = $student->name;
        $this->resetValidation();
    }

    public function cancelEditStudent(): void
    {
        $this->reset(['editingStudentId', 'studentClassId', 'studentNisn', 'studentNumber', 'studentName']);
        $this->resetValidation();
    }

    public function toggleStudentStatus(int $studentId): void
    {
        $this->authorizeAdmin();
        $student = Student::query()->where('school_id', $this->selectedSchoolId)->findOrFail($studentId);
        $student->update([
            'status' => $student->status === RecordStatus::Active
                ? RecordStatus::Inactive->value
                : RecordStatus::Active->value,
        ]);
    }

    public function deleteStudent(int $studentId): void
    {
        $this->authorizeAdmin();
        $student = Student::query()->where('school_id', $this->selectedSchoolId)->findOrFail($studentId);

        if ($student->examAssignments()->exists() || $student->roomAssignments()->exists()) {
            session()->flash('master_notice', 'Siswa tidak dapat dihapus karena sudah memiliki riwayat ujian atau penempatan. Nonaktifkan siswa jika tidak lagi digunakan.');

            return;
        }

        $student->delete();
        if ($this->editingStudentId === $studentId) {
            $this->cancelEditStudent();
        }
        session()->flash('master_notice', 'Data siswa berhasil dihapus.');
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        $schools = School::query()->orderBy('name')->get();
        $classes = $this->selectedSchoolId
            ? SchoolClass::query()->where('school_id', $this->selectedSchoolId)->orderBy('code')->get()
            : collect();
        $subjects = $this->selectedSchoolId
            ? Subject::query()->where('school_id', $this->selectedSchoolId)->orderBy('code')->get()
            : collect();
        $students = $this->selectedSchoolId
            ? Student::query()->with('schoolClass')->where('school_id', $this->selectedSchoolId)->orderBy('name')->limit(100)->get()
            : collect();

        $importHeaders = $this->currentImportType()->expectedHeaders();
        if ($this->tab === 'students' && $this->importTargetClassId !== null) {
            $importHeaders = array_values(array_diff($importHeaders, ['class_code']));
        }

        return view('livewire.staff.master-manager', [
            'schools' => $schools,
            'importBatches' => ImportBatch::query()->when($this->selectedSchoolId, fn ($query) => $query->where('school_id', $this->selectedSchoolId))->where('entity_type', $this->currentImportType()->value)->latest()->limit(5)->get(),
            'importHeaders' => $importHeaders,
            'classes' => $classes,
            'subjects' => $subjects,
            'students' => $students,
        ])->layout('layouts.staff', ['title' => 'Master Sekolah & Data']);
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);
    }

    protected function authorizeSuperAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isSuperAdmin(), 403, 'Hanya Super Admin Pusat yang dapat menghapus sekolah.');
    }
}
