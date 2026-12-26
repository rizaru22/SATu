<?php

namespace App\Livewire\Staff;

use App\Enums\RecordStatus;
use App\Enums\RoleName;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class UserManager extends Component
{
    public ?int $schoolId = null;
    public string $name = '';
    public string $email = '';
    public string $password = '';

    /** @var list<string> */
    public array $selectedRoles = [];

    public function mount(): void
    {
        $this->authorizeAdmin();
        $user = auth()->user();
        $this->schoolId = $user->isSuperAdmin() ? School::query()->value('id') : $user->school_id;
    }

    public function createUser(): void
    {
        $this->authorizeAdmin();
        $actor = auth()->user();
        $this->email = Str::lower(trim($this->email));
        $this->name = trim($this->name);

        $this->validate([
            'schoolId' => ['nullable', 'exists:schools,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'selectedRoles' => ['required', 'array', 'min:1'],
            'selectedRoles.*' => ['required', 'string', 'exists:roles,name'],
        ]);

        if (! $actor->isSuperAdmin()) {
            abort_unless($actor->school_id !== null, 403);
            $this->schoolId = $actor->school_id;
            if (in_array(RoleName::SuperAdmin->value, $this->selectedRoles, true)) {
                throw ValidationException::withMessages(['selectedRoles' => 'Admin Sekolah tidak dapat membuat akun Super Admin.']);
            }
        }

        $isCreatingSuperAdmin = in_array(RoleName::SuperAdmin->value, $this->selectedRoles, true);
        if ($isCreatingSuperAdmin && $this->schoolId !== null) {
            throw ValidationException::withMessages(['schoolId' => 'Akun Super Admin harus berada di tingkat pusat (tanpa sekolah).']);
        }

        $user = User::query()->create([
            'school_id' => $isCreatingSuperAdmin ? null : $this->schoolId,
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'email_verified_at' => now(),
            'status' => RecordStatus::Active->value,
        ]);

        $roleIds = Role::query()->whereIn('name', $this->selectedRoles)->pluck('id')->all();
        $user->roles()->sync($roleIds);

        $this->reset(['name', 'email', 'password', 'selectedRoles']);
        session()->flash('user_notice', 'Akun staf berhasil dibuat.');
    }

    public function toggleRole(int $userId, string $roleName): void
    {
        $this->authorizeAdmin();
        $actor = auth()->user();
        $target = User::query()->findOrFail($userId);
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        if (! $actor->isSuperAdmin()) {
            abort_unless($target->school_id === $actor->school_id, 404);
            abort_if($roleName === RoleName::SuperAdmin->value || $target->isSuperAdmin(), 403);
        }

        if ($target->id === $actor->id && $roleName === RoleName::SuperAdmin->value && $target->hasRole($roleName)) {
            $this->addError('user_action', 'Anda tidak dapat mencabut role Super Admin dari akun sendiri.');
            return;
        }

        if ($target->hasRole($roleName)) {
            $target->roles()->detach($role->id);
        } else {
            $target->roles()->attach($role->id);
        }
    }

    public function toggleStatus(int $userId): void
    {
        $this->authorizeAdmin();
        $actor = auth()->user();
        $target = User::query()->findOrFail($userId);

        abort_if($target->id === $actor->id, 403, 'Anda tidak dapat menonaktifkan akun sendiri.');
        if (! $actor->isSuperAdmin()) {
            abort_unless($target->school_id === $actor->school_id && ! $target->isSuperAdmin(), 404);
        }

        $target->update([
            'status' => $target->status === RecordStatus::Active
                ? RecordStatus::Inactive->value
                : RecordStatus::Active->value,
        ]);
    }

    public function render(): View
    {
        $this->authorizeAdmin();
        $actor = auth()->user();

        $roles = Role::query()
            ->when(! $actor->isSuperAdmin(), fn ($query) => $query->where('name', '!=', RoleName::SuperAdmin->value))
            ->orderBy('name')
            ->get();

        $users = User::query()
            ->with(['school', 'roles'])
            ->when(! $actor->isSuperAdmin(), fn ($query) => $query->where('school_id', $actor->school_id))
            ->orderBy('name')
            ->get();

        return view('livewire.staff.user-manager', [
            'schools' => School::query()->orderBy('name')->get(),
            'roles' => $roles,
            'users' => $users,
        ])->layout('layouts.staff', ['title' => 'Staf & Hak Akses']);
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);
    }
}
