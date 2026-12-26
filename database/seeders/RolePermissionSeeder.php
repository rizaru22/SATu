<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'schools.manage' => 'Kelola sekolah',
            'master.manage' => 'Kelola kelas, siswa, mapel, dan impor',
            'users.manage' => 'Kelola akun staf dan hak akses',
            'exams.manage' => 'Kelola judul ujian, jadwal, sesi, dan ruang',
            'credentials.issue' => 'Terbitkan dan reset kartu peserta',
            'attempts.unlock' => 'Buka sesi ujian yang terkunci',
            'questions.manage' => 'Kelola bank soal dan duplikasi soal',
            'grading.manage' => 'Nilai esai dan publikasi nilai',
            'rooms.proctor' => 'Kelola token ruang, pindah ruang, dan monitoring',
        ];

        $permissionIds = [];

        foreach ($permissions as $name => $label) {
            $permission = Permission::query()->updateOrCreate(['name' => $name], ['label' => $label]);
            $permissionIds[$name] = $permission->id;
        }

        $roleDefinitions = [
            RoleName::SuperAdmin->value => [
                'label' => RoleName::SuperAdmin->label(),
                'permissions' => array_keys($permissions),
            ],
            RoleName::Admin->value => [
                'label' => RoleName::Admin->label(),
                'permissions' => array_keys($permissions),
            ],
            RoleName::Teacher->value => [
                'label' => RoleName::Teacher->label(),
                'permissions' => ['questions.manage', 'grading.manage'],
            ],
            RoleName::Proctor->value => [
                'label' => RoleName::Proctor->label(),
                'permissions' => ['rooms.proctor'],
            ],
        ];

        foreach ($roleDefinitions as $name => $definition) {
            $role = Role::query()->updateOrCreate(['name' => $name], ['label' => $definition['label']]);
            $syncIds = array_map(fn (string $permissionName): int => $permissionIds[$permissionName], $definition['permissions']);
            $role->permissions()->sync($syncIds);
        }
    }
}
