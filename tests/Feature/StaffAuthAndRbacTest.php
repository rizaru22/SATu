<?php

use App\Enums\RecordStatus;
use App\Enums\RoleName;
use App\Livewire\Staff\Login as StaffLogin;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('staff login authenticates active user and redirects to dashboard', function () {
    $user = User::factory()->create([
        'status' => RecordStatus::Active->value,
    ]);

    Livewire::test(StaffLogin::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('inactive staff cannot authenticate via staff login or fortify endpoint', function () {
    $user = User::factory()->create([
        'status' => RecordStatus::Inactive->value,
    ]);

    Livewire::test(StaffLogin::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('submit')
        ->assertHasErrors(['email']);

    $this->assertGuest();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('staff routes enforce role-based access control', function () {
    $teacherRole = Role::query()->where('name', RoleName::Teacher->value)->firstOrFail();
    $proctorRole = Role::query()->where('name', RoleName::Proctor->value)->firstOrFail();
    $adminRole = Role::query()->where('name', RoleName::Admin->value)->firstOrFail();

    $teacher = User::factory()->create();
    $teacher->roles()->attach($teacherRole);

    $proctor = User::factory()->create();
    $proctor->roles()->attach($proctorRole);

    $admin = User::factory()->create();
    $admin->roles()->attach($adminRole);

    $this->actingAs($teacher)->get(route('staff.questions'))->assertOk();
    $this->actingAs($teacher)->get(route('staff.grading'))->assertOk();
    $this->actingAs($teacher)->get(route('staff.master'))->assertForbidden();
    $this->actingAs($teacher)->get(route('staff.incidents'))->assertForbidden();

    $this->actingAs($proctor)->get(route('staff.proctor'))->assertOk();
    $this->actingAs($proctor)->get(route('staff.incidents'))->assertForbidden();
    $this->actingAs($proctor)->get(route('staff.questions'))->assertForbidden();

    $this->actingAs($admin)->get(route('staff.master'))->assertOk();
    $this->actingAs($admin)->get(route('staff.users'))->assertOk();
    $this->actingAs($admin)->get(route('staff.import'))->assertOk();
    $this->actingAs($admin)->get(route('staff.exams'))->assertOk();
    $this->actingAs($admin)->get(route('staff.incidents'))->assertOk();
    $this->actingAs($admin)->get(route('staff.questions'))->assertOk();
    $this->actingAs($admin)->get(route('staff.grading'))->assertOk();
    $this->actingAs($admin)->get(route('staff.proctor'))->assertOk();
});
