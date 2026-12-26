<?php

namespace App\Livewire\Staff;

use App\Models\ExamRoom;
use App\Models\RoomStudentAssignment;
use App\Models\RoomToken;
use App\Models\Student;
use App\Models\User;
use App\Services\RoomPlacementService;
use App\Services\RoomTokenService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ProctorConsole extends Component
{
    public ?int $selectedRoomId = null;

    public string $issuedPlainToken = '';

    public ?string $issuedExpiresAt = null;

    public ?int $moveStudentId = null;

    public ?int $targetRoomId = null;

    public string $moveReason = '';

    public function mount(): void
    {
        $this->authorizeProctor();
        $this->selectedRoomId = $this->accessibleRoomsQuery()->value('id');
    }

    public function rotateToken(RoomTokenService $tokenService): void
    {
        $this->authorizeProctor();

        if ($this->selectedRoomId === null) {
            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        $room = $this->accessibleRoomsQuery()->findOrFail($this->selectedRoomId);
        $result = $tokenService->rotateToken($room, $actor);

        $this->issuedPlainToken = $result['plain_token'];
        $this->issuedExpiresAt = $result['token']->expires_at->format('d/m/Y H:i:s');
        session()->flash('proctor_notice', 'Token baru berhasil diterbitkan (berlaku 30 menit).');
    }

    public function moveStudent(RoomPlacementService $placementService): void
    {
        $this->authorizeProctor();

        $this->validate([
            'moveStudentId' => ['required', 'exists:students,id'],
            'targetRoomId' => ['required', 'exists:exam_rooms,id'],
            'moveReason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        /** @var User $actor */
        $actor = auth()->user();
        $student = Student::query()->findOrFail($this->moveStudentId);
        $targetRoom = ExamRoom::query()->findOrFail($this->targetRoomId);

        try {
            $placementService->assignOrMoveStudent($student, $targetRoom, $actor, trim($this->moveReason));
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->addError('targetRoomId', $message);
                }
            }

            return;
        }

        $this->reset(['moveStudentId', 'targetRoomId', 'moveReason']);
        session()->flash('proctor_notice', 'Peserta berhasil dipindahkan ruang dengan histori tersimpan.');
    }

    public function render(): View
    {
        $this->authorizeProctor();

        $rooms = $this->accessibleRoomsQuery()
            ->with(['sitting.exam', 'proctor'])
            ->orderBy('name')
            ->get();

        $selectedRoom = $this->selectedRoomId
            ? $this->accessibleRoomsQuery()->with(['sitting.exam'])->find($this->selectedRoomId)
            : null;

        $activeToken = $selectedRoom
            ? RoomToken::query()
                ->where('exam_room_id', $selectedRoom->id)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->latest('starts_at')
                ->first()
            : null;

        $placements = $selectedRoom
            ? RoomStudentAssignment::query()
                ->with(['student.schoolClass', 'student.examAssignments.attempts.examSubject.subject'])
                ->where('exam_room_id', $selectedRoom->id)
                ->whereNull('ends_at')
                ->get()
            : collect();

        $allExamRooms = $selectedRoom
            ? ExamRoom::query()
                ->with('sitting')
                ->whereHas('sitting', fn ($q) => $q->where('exam_id', $selectedRoom->sitting->exam_id))
                ->orderBy('name')
                ->get()
            : collect();

        return view('livewire.staff.proctor-console', [
            'rooms' => $rooms,
            'selectedRoom' => $selectedRoom,
            'activeToken' => $activeToken,
            'placements' => $placements,
            'allExamRooms' => $allExamRooms,
        ])->layout('layouts.staff', ['title' => 'Ruang Pengawasan & Token']);
    }

    /**
     * @return Builder<ExamRoom>
     */
    protected function accessibleRoomsQuery()
    {
        /** @var User $user */
        $user = auth()->user();
        $query = ExamRoom::query();

        if (! $user->isAdmin()) {
            $query->where('proctor_id', $user->id);
        }

        return $query;
    }

    protected function authorizeProctor(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->hasAnyRole('admin', 'proctor'), 403);
    }
}
