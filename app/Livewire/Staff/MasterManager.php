<?php

namespace App\Livewire\Staff;

use App\Enums\RecordStatus;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MasterManager extends Component
{
    public string $tab = 'schools';

    public ?int $selectedSchoolId = null;

    // School form
    public string $schoolCode = '';

    public string $schoolName = '';

    public string $schoolTimezone = 'Asia/Jakarta';

    // Class form
    public string $classCode = '';

    public string $className = '';

    public string $classGrade = '';

    // Subject form
    public string $subjectCode = '';

    public string $subjectName = '';

    // Student form
    public ?int $studentClassId = null;

    public string $studentNisn = '';

    public string $studentNumber = '';

    public string $studentName = '';

    public function mount(): void
    {
        $this->authorizeAdmin();
        $user = auth()->user();
        $this->selectedSchoolId = $user->school_id ?? School::query()->value('id');
    }

    public function saveSchool(): void
    {
        $this->authorizeAdmin();
        $this->schoolCode = Str::upper(trim($this->schoolCode));
        $this->schoolName = trim($this->schoolName);

        $this->validate([
            'schoolCode' => ['required', 'string', 'max:50', 'unique:schools,code'],
            'schoolName' => ['required', 'string', 'max:255'],
            'schoolTimezone' => ['required', 'string', 'max:64'],
        ]);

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
                Rule::unique('classes', 'code')->where('school_id', $this->selectedSchoolId),
            ],
            'className' => ['required', 'string', 'max:255'],
            'classGrade' => ['nullable', 'string', 'max:30'],
        ]);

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
                Rule::unique('subjects', 'code')->where('school_id', $this->selectedSchoolId),
            ],
            'subjectName' => ['required', 'string', 'max:255'],
        ]);

        Subject::query()->create([
            'school_id' => $this->selectedSchoolId,
            'code' => $this->subjectCode,
            'name' => $this->subjectName,
            'status' => RecordStatus::Active->value,
        ]);

        $this->reset(['subjectCode', 'subjectName']);
        session()->flash('master_notice', 'Mata pelajaran berhasil ditambahkan.');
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
                Rule::unique('students', 'nisn')->where('school_id', $this->selectedSchoolId),
            ],
            'studentNumber' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('students', 'student_number')->where('school_id', $this->selectedSchoolId),
            ],
            'studentName' => ['required', 'string', 'max:255'],
        ]);

        if ($this->studentNisn === '' && $this->studentNumber === '') {
            $this->addError('studentNisn', 'Minimal salah satu dari NISN atau Nomor Induk harus diisi.');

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

    public function toggleStudentStatus(int $studentId): void
    {
        $this->authorizeAdmin();
        $student = Student::query()->findOrFail($studentId);
        $student->update([
            'status' => $student->status === RecordStatus::Active
                ? RecordStatus::Inactive->value
                : RecordStatus::Active->value,
        ]);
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

        return view('livewire.staff.master-manager', [
            'schools' => $schools,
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
}
