<?php

namespace App\Livewire\Staff;

use App\Enums\RecordStatus;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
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
        $this->schoolId = auth()->user()->school_id ?? School::query()->value('id');
    }

    public function createUser(): void
    {
        $this->authorizeAdmin();
        $this->email = Str::lower(trim($this->email));
        $this->name = trim($this->name);

        $this->validate([
            'schoolId' => ['nullable', 'exists:schools,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'selectedRoles' => ['required', 'array', 'min:1'],
            'selectedRoles.*' => ['exists:roles,name'],
        ]);

        $user = User::query()->create([
            'school_id' => $this->schoolId,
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
        $target = User::query()->findOrFail($userId);
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        if ($target->hasRole($roleName)) {
            $target->roles()->detach($role->id);
        } else {
            $target->roles()->attach($role->id);
        }
    }

    public function toggleStatus(int $userId): void
    {
        $this->authorizeAdmin();
        $target = User::query()->findOrFail($userId);

        if ($target->id === auth()->id()) {
            $this->addError('user_action', 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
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

        return view('livewire.staff.user-manager', [
            'schools' => School::query()->orderBy('name')->get(),
            'roles' => Role::query()->orderBy('name')->get(),
            'users' => User::query()->with(['school', 'roles'])->orderBy('name')->get(),
        ])->layout('layouts.staff', ['title' => 'Staf & Hak Akses']);
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);
    }
}
