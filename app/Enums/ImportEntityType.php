<?php

namespace App\Enums;

enum ImportEntityType: string
{
    case Schools = 'schools';
    case Students = 'students';
    case Staff = 'staff';
    case Classes = 'classes';
    case Subjects = 'subjects';

    public function label(): string
    {
        return match ($this) {
            self::Schools => 'Sekolah',
            self::Students => 'Siswa',
            self::Staff => 'Guru / Staf',
            self::Classes => 'Kelas',
            self::Subjects => 'Mata Pelajaran',
        };
    }

    /**
     * @return list<string>
     */
    public function expectedHeaders(): array
    {
        return match ($this) {
            self::Schools => ['code', 'name', 'timezone', 'status'],
            self::Students => ['nisn', 'student_number', 'name', 'class_code', 'status'],
            self::Staff => ['name', 'email', 'role_code', 'status'],
            self::Classes => ['code', 'name', 'grade_level', 'status'],
            self::Subjects => ['code', 'name', 'status'],
        };
    }
}
