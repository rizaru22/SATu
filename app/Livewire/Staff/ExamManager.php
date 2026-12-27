<?php

namespace App\Livewire\Staff;

use App\Enums\ExamStatus;
use App\Enums\RecordStatus;
use App\Enums\RoleName;
use App\Models\CredentialIssuanceBatch;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamRoom;
use App\Models\RoomStudentAssignment;
use App\Models\ExamSitting;
use App\Models\ExamSubject;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\CredentialIssuanceService;
use App\Services\RoomPlacementService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class ExamManager extends Component
{
    use WithPagination;
    public ?int $selectedSchoolId = null;

    public ?int $selectedExamId = null;

    // Exam form
    public string $examCode = '';

    public string $examTitle = '';

    public string $academicYear = '2026/2027';

    public string $period = 'Ganjil';

    public int $tabSwitchLimit = 2;

    // Exam subject form
    public ?int $subjectId = null;

    public ?int $teacherId = null;

    public int $durationMinutes = 60;

    public bool $shuffleQuestions = true;

    public bool $shuffleOptions = true;

    public ?int $editingExamSubjectId = null;

    public string $editSubjectStartsAt = '';

    public string $editSubjectEndsAt = '';

    public ?int $editSubjectId = null;

    public ?int $editTeacherId = null;

    public int $editDurationMinutes = 60;

    public bool $editShuffleQuestions = true;

    public bool $editShuffleOptions = true;

    /** @var list<int> */
    public array $editSelectedClassIds = [];

    public string $subjectStartsAt = '';

    public string $subjectEndsAt = '';

    /** @var list<int> */
    public array $selectedClassIds = [];

    // Sitting & room form
    public string $sittingCode = '';

    public string $sittingName = '';

    public string $sittingStartsAt = '';

    public string $sittingEndsAt = '';

    public ?int $selectedSittingId = null;

    public ?int $editingSittingId = null;

    public string $editSittingCode = '';

    public string $editSittingName = '';

    public string $editSittingStartsAt = '';

    public string $editSittingEndsAt = '';

    public ?int $editingRoomId = null;

    public string $editRoomCode = '';

    public string $editRoomName = '';

    public ?int $editRoomProctorId = null;

    public string $roomCode = '';

    public string $roomName = '';

    public int $roomCapacity = 32;

    public ?int $proctorId = null;

    // Placement
    public ?int $placeStudentId = null;

    public ?int $placeRoomId = null;

    /** @var array<int, int|string|null> */
    public array $placementRoomIds = [];

    /** @var array<int, int|string|null> */
    public array $placementSittingIds = [];

    /** @var list<int> */
    public array $selectedStudentIds = [];

    public string $studentSearch = '';

    public string $placementClassFilter = '';

    // Scheduled subject table filters
    public string $scheduledSubjectSearch = '';

    public string $scheduledSubjectClassFilter = '';

    public string $scheduledSubjectTeacherFilter = '';

    public string $scheduledSubjectStatusFilter = '';

    public int $scheduledSubjectPerPage = 10;

    /** @var list<array<string, mixed>> */
    public array $printableCards = [];

    public function mount(): void
    {
        $this->authorizeAdmin();
        $this->selectedSchoolId = auth()->user()->school_id ?? School::query()->value('id');
        $this->selectedExamId = Exam::query()->latest()->value('id');
        $this->sittingStartsAt = now()->format('Y-m-d\TH:i');
        $this->sittingEndsAt = now()->addHours(4)->format('Y-m-d\TH:i');
    }

    public function createExam(): void
    {
        $this->authorizeAdmin();
        $this->examCode = Str::upper(trim($this->examCode));
        $this->examTitle = trim($this->examTitle);

        $this->validate([
            'selectedSchoolId' => ['required', 'exists:schools,id'],
            'examCode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('exams', 'code')->where('school_id', $this->selectedSchoolId),
            ],
            'examTitle' => ['required', 'string', 'max:255'],
            'academicYear' => ['required', 'string', 'max:20'],
            'period' => ['nullable', 'string', 'max:50'],
            'tabSwitchLimit' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        /** @var User $actor */
        $actor = auth()->user();

        $exam = Exam::query()->create([
            'school_id' => $this->selectedSchoolId,
            'code' => $this->examCode,
            'title' => $this->examTitle,
            'academic_year' => $this->academicYear,
            'period' => trim($this->period) !== '' ? trim($this->period) : null,
            'tab_switch_limit' => $this->tabSwitchLimit,
            'status' => ExamStatus::Active->value,
            'created_by' => $actor->id,
        ]);

        $this->selectedExamId = $exam->id;
        $this->reset(['examCode', 'examTitle', 'printableCards']);
        session()->flash('exam_notice', 'Judul ujian berhasil dibuat.');
    }

    public function updateExamStatus(int $examId, string $status): void
    {
        $this->authorizeAdmin();
        $exam = Exam::query()->findOrFail($examId);
        $enumStatus = ExamStatus::from($status);
        $exam->update(['status' => $enumStatus->value]);
    }

    public function addExamSubject(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'selectedExamId' => ['required', 'exists:exams,id'],
            'subjectId' => ['required', 'exists:subjects,id'],
            'teacherId' => ['nullable', 'exists:users,id'],
            'durationMinutes' => ['required', 'integer', 'min:5', 'max:480'],
            'subjectStartsAt' => ['nullable', 'date'],
            'subjectEndsAt' => ['nullable', 'date', 'after_or_equal:subjectStartsAt'],
            'selectedClassIds' => ['array'],
        ]);

        $examSubject = ExamSubject::query()->updateOrCreate(
            [
                'exam_id' => $this->selectedExamId,
                'subject_id' => $this->subjectId,
            ],
            [
                'teacher_id' => $this->teacherId,
                'duration_minutes' => $this->durationMinutes,
                'shuffle_questions' => $this->shuffleQuestions,
                'shuffle_options' => $this->shuffleOptions,
                'starts_at' => $this->subjectStartsAt !== '' ? $this->subjectStartsAt : null,
                'ends_at' => $this->subjectEndsAt !== '' ? $this->subjectEndsAt : null,
                'status' => ExamStatus::Active->value,
            ],
        );

        $examSubject->classes()->sync($this->selectedClassIds);
        $this->reset(['subjectId', 'teacherId', 'selectedClassIds']);
        $this->shuffleQuestions = true;
        $this->shuffleOptions = true;
        session()->flash('exam_notice', 'Mapel ujian berhasil ditambahkan.');
    }

    public function editExamSubject(int $examSubjectId): void
    {
        $this->authorizeAdmin();
        $examSubject = ExamSubject::query()->with('classes')->where('exam_id', $this->selectedExamId)->findOrFail($examSubjectId);
        $this->editingExamSubjectId = $examSubject->id;
        $this->editSubjectId = $examSubject->subject_id;
        $this->editTeacherId = $examSubject->teacher_id;
        $this->editDurationMinutes = $examSubject->duration_minutes;
        $this->editShuffleQuestions = $examSubject->shuffle_questions;
        $this->editShuffleOptions = $examSubject->shuffle_options;
        $this->editSubjectStartsAt = $examSubject->starts_at?->format('Y-m-d\\TH:i') ?? '';
        $this->editSubjectEndsAt = $examSubject->ends_at?->format('Y-m-d\\TH:i') ?? '';
        $this->editSelectedClassIds = $examSubject->classes->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->resetValidation();
    }

    public function updateExamSubject(): void
    {
        $this->authorizeAdmin();
        $examSubject = ExamSubject::query()->where('exam_id', $this->selectedExamId)->findOrFail($this->editingExamSubjectId);
        $this->validate([
            'editSubjectId' => ['required', Rule::exists('subjects', 'id')->where('school_id', Exam::query()->findOrFail($this->selectedExamId)->school_id)],
            'editTeacherId' => ['nullable', 'exists:users,id'],
            'editDurationMinutes' => ['required', 'integer', 'min:5', 'max:480'],
            'editShuffleQuestions' => ['required', 'boolean'],
            'editShuffleOptions' => ['required', 'boolean'],
            'editSubjectStartsAt' => ['nullable', 'date'],
            'editSubjectEndsAt' => ['nullable', 'date', 'after_or_equal:editSubjectStartsAt'],
            'editSelectedClassIds' => ['array'],
            'editSelectedClassIds.*' => ['integer', 'exists:classes,id'],
        ]);
        $duplicate = ExamSubject::query()->where('exam_id', $this->selectedExamId)->where('subject_id', $this->editSubjectId)->where('id', '!=', $examSubject->id)->exists();
        if ($duplicate) {
            $this->addError('editSubjectId', 'Mata pelajaran ini sudah ditambahkan pada ujian tersebut.');
            return;
        }

        $examSubject->update([
            'subject_id' => $this->editSubjectId,
            'teacher_id' => $this->editTeacherId,
            'duration_minutes' => $this->editDurationMinutes,
            'shuffle_questions' => $this->editShuffleQuestions,
            'shuffle_options' => $this->editShuffleOptions,
            'starts_at' => $this->editSubjectStartsAt !== '' ? $this->editSubjectStartsAt : null,
            'ends_at' => $this->editSubjectEndsAt !== '' ? $this->editSubjectEndsAt : null,
        ]);
        $examSubject->classes()->sync($this->editSelectedClassIds);
        $this->cancelEditExamSubject();
        session()->flash('exam_notice', 'Pengaturan mata pelajaran ujian berhasil diperbarui.');
    }

    public function toggleExamSubjectStatus(int $examSubjectId): void
    {
        $this->authorizeAdmin();
        $examSubject = ExamSubject::query()->where('exam_id', $this->selectedExamId)->findOrFail($examSubjectId);
        $nextStatus = $examSubject->status === ExamStatus::Active ? ExamStatus::Inactive : ExamStatus::Active;
        $examSubject->update(['status' => $nextStatus->value]);
        session()->flash('exam_notice', $nextStatus === ExamStatus::Active
            ? 'Mata pelajaran ujian berhasil diaktifkan.'
            : 'Mata pelajaran ujian berhasil dinonaktifkan.');
    }

    public function cancelEditExamSubject(): void
    {
        $this->reset(['editingExamSubjectId', 'editSubjectId', 'editTeacherId', 'editDurationMinutes', 'editShuffleQuestions', 'editShuffleOptions', 'editSubjectStartsAt', 'editSubjectEndsAt', 'editSelectedClassIds']);
        $this->editDurationMinutes = 60;
        $this->resetValidation();
    }

    public function createSitting(): void
    {
        $this->authorizeAdmin();
        $this->sittingCode = Str::upper(trim($this->sittingCode));
        $this->sittingName = trim($this->sittingName);

        $this->validate([
            'selectedExamId' => ['required', 'exists:exams,id'],
            'sittingCode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('exam_sittings', 'code')->where('exam_id', $this->selectedExamId),
            ],
            'sittingName' => ['required', 'string', 'max:255'],
            'sittingStartsAt' => ['required', 'date'],
            'sittingEndsAt' => ['required', 'date', 'after:sittingStartsAt'],
        ]);

        $sitting = ExamSitting::query()->create([
            'exam_id' => $this->selectedExamId,
            'code' => $this->sittingCode,
            'name' => $this->sittingName,
            'starts_at' => $this->sittingStartsAt,
            'ends_at' => $this->sittingEndsAt,
            'status' => RecordStatus::Active->value,
        ]);

        $this->selectedSittingId = $sitting->id;
        $this->reset(['sittingCode', 'sittingName']);
        session()->flash('exam_notice', 'Sesi pelaksanaan berhasil dibuat.');
    }

    public function createRoom(): void
    {
        $this->authorizeAdmin();
        $this->roomCode = Str::upper(trim($this->roomCode));
        $this->roomName = trim($this->roomName);

        $this->validate([
            'selectedSittingId' => ['required', 'exists:exam_sittings,id'],
            'roomCode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('exam_rooms', 'code')->where('exam_sitting_id', $this->selectedSittingId),
            ],
            'roomName' => ['required', 'string', 'max:255'],
            'roomCapacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'proctorId' => ['nullable', 'exists:users,id'],
        ]);

        ExamRoom::query()->create([
            'exam_sitting_id' => $this->selectedSittingId,
            'code' => $this->roomCode,
            'name' => $this->roomName,
            'capacity' => $this->roomCapacity,
            'proctor_id' => $this->proctorId,
        ]);

        $this->reset(['roomCode', 'roomName']);
        session()->flash('exam_notice', 'Ruang ujian berhasil ditambahkan.');
    }



    public function editSitting(int $sittingId): void
    {
        $this->authorizeAdmin();
        $sitting = ExamSitting::query()
            ->where('exam_id', $this->selectedExamId)
            ->findOrFail($sittingId);

        $this->editingSittingId = $sitting->id;
        $this->editSittingCode = $sitting->code;
        $this->editSittingName = $sitting->name;
        $this->editSittingStartsAt = $sitting->starts_at?->format('Y-m-d\\TH:i') ?? '';
        $this->editSittingEndsAt = $sitting->ends_at?->format('Y-m-d\\TH:i') ?? '';
        $this->resetValidation();
    }

    public function updateSitting(): void
    {
        $this->authorizeAdmin();
        $sitting = ExamSitting::query()
            ->where('exam_id', $this->selectedExamId)
            ->findOrFail($this->editingSittingId);

        $this->editSittingCode = Str::upper(trim($this->editSittingCode));
        $this->editSittingName = trim($this->editSittingName);

        $this->validate([
            'editSittingCode' => [
                'required', 'string', 'max:50',
                Rule::unique('exam_sittings', 'code')
                    ->where('exam_id', $this->selectedExamId)
                    ->ignore($sitting->id),
            ],
            'editSittingName' => ['required', 'string', 'max:255'],
            'editSittingStartsAt' => ['required', 'date'],
            'editSittingEndsAt' => ['required', 'date', 'after:editSittingStartsAt'],
        ]);

        $sitting->update([
            'code' => $this->editSittingCode,
            'name' => $this->editSittingName,
            'starts_at' => $this->editSittingStartsAt,
            'ends_at' => $this->editSittingEndsAt,
        ]);

        $this->cancelEditSitting();
        session()->flash('exam_notice', 'Kode dan nama sesi berhasil diperbarui.');
    }

    public function cancelEditSitting(): void
    {
        $this->reset(['editingSittingId', 'editSittingCode', 'editSittingName', 'editSittingStartsAt', 'editSittingEndsAt']);
        $this->resetValidation();
    }

    public function editRoom(int $roomId): void
    {
        $this->authorizeAdmin();
        $room = ExamRoom::query()
            ->whereHas('sitting', fn ($q) => $q->where('exam_id', $this->selectedExamId))
            ->findOrFail($roomId);

        $this->editingRoomId = $room->id;
        $this->editRoomCode = $room->code;
        $this->editRoomName = $room->name;
        $this->editRoomProctorId = $room->proctor_id;
        $this->resetValidation();
    }

    public function updateRoom(): void
    {
        $this->authorizeAdmin();
        $room = ExamRoom::query()
            ->whereHas('sitting', fn ($q) => $q->where('exam_id', $this->selectedExamId))
            ->findOrFail($this->editingRoomId);

        $this->editRoomCode = Str::upper(trim($this->editRoomCode));
        $this->editRoomName = trim($this->editRoomName);

        $this->validate([
            'editRoomCode' => [
                'required', 'string', 'max:50',
                Rule::unique('exam_rooms', 'code')
                    ->where('exam_sitting_id', $room->exam_sitting_id)
                    ->ignore($room->id),
            ],
            'editRoomName' => ['required', 'string', 'max:255'],
            'editRoomProctorId' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $room->update([
            'code' => $this->editRoomCode,
            'name' => $this->editRoomName,
            'proctor_id' => $this->editRoomProctorId,
        ]);

        $this->cancelEditRoom();
        session()->flash('exam_notice', 'Kode dan nama ruang berhasil diperbarui.');
    }

    public function cancelEditRoom(): void
    {
        $this->reset(['editingRoomId', 'editRoomCode', 'editRoomName', 'editRoomProctorId']);
        $this->resetValidation();
    }


    public function updatedScheduledSubjectSearch(): void
    {
        $this->resetPage('scheduledSubjectsPage');
    }

    public function updatedScheduledSubjectClassFilter(): void
    {
        $this->resetPage('scheduledSubjectsPage');
    }

    public function updatedScheduledSubjectTeacherFilter(): void
    {
        $this->resetPage('scheduledSubjectsPage');
    }

    public function updatedScheduledSubjectStatusFilter(): void
    {
        $this->resetPage('scheduledSubjectsPage');
    }

    public function updatedScheduledSubjectPerPage(): void
    {
        $this->resetPage('scheduledSubjectsPage');
    }

    public function updatedPlacementSittingIds(mixed $value, int|string $studentId): void
    {
        unset($this->placementRoomIds[$studentId]);
    }

    public function updatedStudentSearch(): void
    {
        $this->resetPage('placementPage');
    }

    public function updatedPlacementClassFilter(): void
    {
        $this->resetPage('placementPage');
    }

    public function assignStudentRoom(RoomPlacementService $placementService): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'placeStudentId' => ['required', 'exists:students,id'],
            'placeRoomId' => ['required', 'exists:exam_rooms,id'],
        ]);

        /** @var User $actor */
        $actor = auth()->user();
        $student = Student::query()->findOrFail($this->placeStudentId);
        $room = ExamRoom::query()->findOrFail($this->placeRoomId);

        $placementService->assignOrMoveStudent($student, $room, $actor, 'Penempatan awal ruang ujian');
        $this->reset(['placeStudentId', 'placeRoomId']);
        session()->flash('exam_notice', 'Siswa berhasil ditempatkan ke ruang ujian.');
    }

    public function issueCredentials(CredentialIssuanceService $credentialService): void
    {
        $this->authorizeAdmin();

        if ($this->selectedExamId === null) {
            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        $exam = Exam::query()->findOrFail($this->selectedExamId);
        $result = $credentialService->issueForExam($exam, $actor);

        $this->printableCards = $result['cards'];
        session()->flash(
            'exam_notice',
            "Batch {$result['batch']->batch_code} diterbitkan untuk {$result['batch']->recipient_count} peserta baru.",
        );
    }

    public function printAllCards(CredentialIssuanceService $credentialService): void
    {
        $this->authorizeAdmin();
        abort_if($this->selectedExamId === null, 404);
        $this->printableCards = $credentialService->cardsForExam(Exam::query()->findOrFail($this->selectedExamId));
        session()->flash('exam_notice', count($this->printableCards).' kartu peserta dimuat untuk dicetak.');
    }

    public function saveStudentPlacement(int $studentId, RoomPlacementService $placementService): void
    {
        $this->authorizeAdmin();
        abort_if($this->selectedExamId === null, 404);
        $roomId = $this->placementRoomIds[$studentId] ?? null;
        $sittingId = $this->placementSittingIds[$studentId] ?? null;
        validator(['sitting_id' => $sittingId, 'room_id' => $roomId], ['sitting_id' => ['required', 'integer', 'exists:exam_sittings,id'], 'room_id' => ['required', 'integer', 'exists:exam_rooms,id']])->validate();
        $exam = Exam::query()->findOrFail($this->selectedExamId);
        $student = Student::query()->where('school_id', $exam->school_id)->findOrFail($studentId);
        $room = ExamRoom::query()->where('exam_sitting_id', $sittingId)->whereHas('sitting', fn ($q) => $q->where('exam_id', $exam->id))->findOrFail($roomId);
        $placementService->assignOrMoveStudent($student, $room, auth()->user(), 'Penempatan melalui tabel peserta');
        session()->flash('exam_notice', 'Penempatan peserta berhasil disimpan.');
    }

    public function saveBulkPlacements(RoomPlacementService $placementService): void
    {
        $this->authorizeAdmin();
        abort_if($this->selectedExamId === null, 404);
        $this->validate(['selectedStudentIds' => ['required', 'array', 'min:1'], 'selectedStudentIds.*' => ['integer', 'exists:students,id'], 'placeRoomId' => ['required', 'integer', 'exists:exam_rooms,id']]);
        $exam = Exam::query()->findOrFail($this->selectedExamId);
        $room = ExamRoom::query()->whereHas('sitting', fn ($q) => $q->where('exam_id', $exam->id))->findOrFail($this->placeRoomId);
        $students = Student::query()->where('school_id', $exam->school_id)->whereIn('id', $this->selectedStudentIds)->get();
        abort_if($students->count() !== count($this->selectedStudentIds), 422);
        $placementService->assignManyToRoom($students, $room, auth()->user(), 'Penempatan massal melalui tabel peserta');
        $this->reset(['selectedStudentIds', 'placeRoomId']);
        session()->flash('exam_notice', $students->count().' peserta berhasil ditempatkan.');
    }

    public function resetParticipantPassword(int $assignmentId, CredentialIssuanceService $credentialService): void
    {
        $this->authorizeAdmin();

        /** @var User $actor */
        $actor = auth()->user();
        $assignment = ExamAssignment::query()->findOrFail($assignmentId);
        $card = $credentialService->resetPassword($assignment, $actor, 'Reset oleh administrator');

        $this->printableCards = [$card];
        session()->flash('exam_notice', "Password peserta {$card['student_name']} berhasil direset.");
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        $exams = Exam::query()->with('school')->latest()->get();
        $selectedExam = $this->selectedExamId
            ? Exam::query()->with([
                'examSubjects.subject',
                'examSubjects.teacher',
                'examSubjects.classes',
                'examSittings.rooms.proctor',
                'examSittings.rooms.studentAssignments',
                'examAssignments.student.schoolClass',
            ])->find($this->selectedExamId)
            : null;

        $schoolId = $selectedExam->school_id ?? $this->selectedSchoolId;

        $students = $schoolId ? Student::query()
            ->with('schoolClass')
            ->where('school_id', $schoolId)
            ->where('status', RecordStatus::Active->value)
            ->when($this->studentSearch !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', '%'.$this->studentSearch.'%')
                ->orWhere('nisn', 'like', '%'.$this->studentSearch.'%')
                ->orWhere('student_number', 'like', '%'.$this->studentSearch.'%')))
            ->when($this->placementClassFilter !== '', fn ($q) => $q->where('class_id', $this->placementClassFilter))
            ->orderBy('name')
            ->paginate(25, ['*'], 'placementPage')
            : collect();

        $scheduledSubjectQuery = $selectedExam
            ? ExamSubject::query()
                ->with(['subject', 'teacher', 'classes'])
                ->where('exam_id', $selectedExam->id)
                ->when($this->scheduledSubjectSearch !== '', fn ($q) => $q->whereHas('subject', fn ($subject) => $subject
                    ->where('name', 'like', '%'.$this->scheduledSubjectSearch.'%')
                    ->orWhere('code', 'like', '%'.$this->scheduledSubjectSearch.'%')))
                ->when($this->scheduledSubjectClassFilter !== '', fn ($q) => $q->whereHas('classes', fn ($class) => $class->where('school_classes.id', $this->scheduledSubjectClassFilter)))
                ->when($this->scheduledSubjectTeacherFilter !== '', fn ($q) => $q->where('teacher_id', $this->scheduledSubjectTeacherFilter))
                ->when($this->scheduledSubjectStatusFilter !== '', fn ($q) => $q->where('status', $this->scheduledSubjectStatusFilter))
            : ExamSubject::query()->whereRaw('1 = 0');

        $scheduledSubjectCounts = [
            'total' => (clone $scheduledSubjectQuery)->count(),
            'active' => (clone $scheduledSubjectQuery)->where('status', ExamStatus::Active->value)->count(),
        ];

        $scheduledSubjects = $scheduledSubjectQuery
            ->orderBy('id')
            ->paginate($this->scheduledSubjectPerPage, ['*'], 'scheduledSubjectsPage');

        $currentPlacements = $selectedExam
            ? RoomStudentAssignment::query()
                ->with(['room.sitting'])
                ->whereNull('ends_at')
                ->whereHas('room.sitting', fn ($q) => $q->where('exam_id', $selectedExam->id))
                ->get()
                ->keyBy('student_id')
            : collect();

        // Livewire's wire:model values take precedence over Blade's @selected.
        // Hydrate each visible row from its active placement so both dropdowns
        // show the persisted session and room when the page first loads.
        foreach ($students as $student) {
            $placement = $currentPlacements->get($student->id);

            if ($placement && ! array_key_exists($student->id, $this->placementSittingIds)) {
                $this->placementSittingIds[$student->id] = $placement->room->exam_sitting_id;
            }

            if ($placement && ! array_key_exists($student->id, $this->placementRoomIds)) {
                $this->placementRoomIds[$student->id] = $placement->exam_room_id;
            }
        }

        return view('livewire.staff.exam-manager', [
            'schools' => School::query()->orderBy('name')->get(),
            'exams' => $exams,
            'selectedExam' => $selectedExam,
            'scheduledSubjects' => $scheduledSubjects,
            'scheduledSubjectCounts' => $scheduledSubjectCounts,
            'subjects' => $schoolId ? Subject::query()->where('school_id', $schoolId)->orderBy('name')->get() : collect(),
            'classes' => $schoolId ? SchoolClass::query()->where('school_id', $schoolId)->orderBy('code')->get() : collect(),
            'students' => $students,
            'currentPlacements' => $currentPlacements,
            'roomSummaries' => $selectedExam ? $selectedExam->examSittings()->with('rooms.studentAssignments')->get() : collect(),
            'teachers' => User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', [RoleName::Teacher->value, RoleName::Admin->value]))->orderBy('name')->get(),
            'proctors' => User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', [RoleName::Proctor->value, RoleName::Admin->value]))->orderBy('name')->get(),
            'batches' => $selectedExam ? CredentialIssuanceBatch::query()->with('creator')->where('exam_id', $selectedExam->id)->latest()->get() : collect(),
        ])->layout('layouts.staff', ['title' => 'Ujian, Sesi & Kartu']);
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);
    }
}
