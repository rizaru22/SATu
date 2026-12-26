<div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Master Sekolah &amp; Data</h1>
            <p class="text-secondary mb-0">Kelola sekolah, kelas, mata pelajaran, dan daftar siswa.</p>
        </div>
        <div style="min-width: 240px;">
            <select class="form-select" wire:model.live="selectedSchoolId" aria-label="Pilih sekolah">
                <option value="">-- Pilih Sekolah --</option>
                @foreach ($schools as $school)
                    <option wire:key="sch-opt-{{ $school->id }}" value="{{ $school->id }}">{{ $school->code }} — {{ $school->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if (session('master_notice'))
        <div class="alert alert-success small">{{ session('master_notice') }}</div>
    @endif

    <ul class="nav nav-pills mb-4 gap-2">
        <li class="nav-item"><button type="button" wire:click="$set('tab', 'schools')" class="nav-link {{ $tab === 'schools' ? 'active' : '' }}">Sekolah</button></li>
        <li class="nav-item"><button type="button" wire:click="$set('tab', 'classes')" class="nav-link {{ $tab === 'classes' ? 'active' : '' }}">Kelas</button></li>
        <li class="nav-item"><button type="button" wire:click="$set('tab', 'subjects')" class="nav-link {{ $tab === 'subjects' ? 'active' : '' }}">Mata Pelajaran</button></li>
        <li class="nav-item"><button type="button" wire:click="$set('tab', 'students')" class="nav-link {{ $tab === 'students' ? 'active' : '' }}">Siswa</button></li>
    </ul>

    @if ($tab === 'schools')
        @include('livewire.staff.partials.contextual-import')
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">{{ $editingSchoolId ? 'Ubah Data Sekolah' : 'Tambah Sekolah' }}</h2>
                    <form wire:submit="saveSchool">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Kode Sekolah</label>
                            <input type="text" class="form-control @error('schoolCode') is-invalid @enderror" wire:model="schoolCode" placeholder="SMAN1-JKT">
                            @error('schoolCode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nama Sekolah</label>
                            <input type="text" class="form-control @error('schoolName') is-invalid @enderror" wire:model="schoolName">
                            @error('schoolName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Zona Waktu</label>
                            <input type="text" class="form-control" wire:model="schoolTimezone">
                        </div>
                        <div class="d-flex gap-2"><button type="submit" class="btn btn-primary flex-grow-1">{{ $editingSchoolId ? 'Simpan Perubahan' : 'Simpan Sekolah' }}</button>@if ($editingSchoolId)<button type="button" wire:click="cancelEditSchool" class="btn btn-outline-secondary">Batal</button>@endif</div>
                    </form>
                </div>
            </div>
            <div class="col-12 col-lg-8">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">Daftar Sekolah</h2>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Kode</th><th>Nama</th><th>Timezone</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody>
                                @foreach ($schools as $school)
                                    <tr wire:key="sch-row-{{ $school->id }}">
                                        <td class="fw-semibold">{{ $school->code }}</td>
                                        <td>{{ $school->name }}</td>
                                        <td class="small">{{ $school->timezone }}</td>
                                        <td><span class="badge {{ $school->status->value === 'active' ? 'bg-info-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">{{ $school->status->label() }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" wire:click="editSchool({{ $school->id }})" class="btn btn-outline-primary btn-sm">Ubah</button>
                                            <button type="button" wire:click="toggleSchoolStatus({{ $school->id }})" class="btn btn-outline-secondary btn-sm">{{ $school->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" wire:click="deleteSchool({{ $school->id }})" wire:confirm="PERINGATAN: Hapus sekolah {{ $school->name }} secara permanen beserta SELURUH data terkait, termasuk akun pengguna, kelas, siswa, mata pelajaran, ujian, soal, jawaban, hasil, penempatan, token, dan riwayat impor? Tindakan ini tidak dapat dibatalkan. Lanjutkan penghapusan?" class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @elseif ($tab === 'classes')
        @include('livewire.staff.partials.contextual-import')
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">{{ $editingClassId ? 'Ubah Data Kelas' : 'Tambah Kelas' }}</h2>
                    <form wire:submit="saveClass">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Kode Kelas</label>
                            <input type="text" class="form-control @error('classCode') is-invalid @enderror" wire:model="classCode" placeholder="X-IPA-1">
                            @error('classCode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nama Kelas</label>
                            <input type="text" class="form-control @error('className') is-invalid @enderror" wire:model="className" placeholder="X IPA 1">
                            @error('className') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tingkat</label>
                            <input type="text" class="form-control" wire:model="classGrade" placeholder="10">
                        </div>
                        <div class="d-flex gap-2"><button type="submit" class="btn btn-primary flex-grow-1">{{ $editingClassId ? 'Simpan Perubahan' : 'Simpan Kelas' }}</button>@if ($editingClassId)<button type="button" wire:click="cancelEditClass" class="btn btn-outline-secondary">Batal</button>@endif</div>
                    </form>
                </div>
            </div>
            <div class="col-12 col-lg-8">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">Daftar Kelas</h2>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Kode</th><th>Nama</th><th>Tingkat</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($classes as $class)
                                    <tr wire:key="cls-row-{{ $class->id }}">
                                        <td class="fw-semibold">{{ $class->code }}</td>
                                        <td>{{ $class->name }}</td>
                                        <td>{{ $class->grade_level ?? '-' }}</td>
                                        <td><span class="badge {{ $class->status->value === 'active' ? 'bg-info-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">{{ $class->status->label() }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" wire:click="editClass({{ $class->id }})" class="btn btn-outline-primary btn-sm">Ubah</button>
                                            <button type="button" wire:click="toggleClassStatus({{ $class->id }})" class="btn btn-outline-secondary btn-sm">{{ $class->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" wire:click="deleteClass({{ $class->id }})" wire:confirm="Hapus kelas ini secara permanen? Hanya kelas tanpa siswa dan tanpa penugasan ujian yang dapat dihapus." class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-secondary text-center">Belum ada data kelas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @elseif ($tab === 'subjects')
        @include('livewire.staff.partials.contextual-import')
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">{{ $editingSubjectId ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran' }}</h2>
                    <form wire:submit="saveSubject">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Kode Mapel</label>
                            <input type="text" class="form-control @error('subjectCode') is-invalid @enderror" wire:model="subjectCode" placeholder="MTK">
                            @error('subjectCode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Mapel</label>
                            <input type="text" class="form-control @error('subjectName') is-invalid @enderror" wire:model="subjectName" placeholder="Matematika">
                            @error('subjectName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="d-flex gap-2"><button type="submit" class="btn btn-primary flex-grow-1">{{ $editingSubjectId ? 'Simpan Perubahan' : 'Simpan Mapel' }}</button>@if ($editingSubjectId)<button type="button" wire:click="cancelEditSubject" class="btn btn-outline-secondary">Batal</button>@endif</div>
                    </form>
                </div>
            </div>
            <div class="col-12 col-lg-8">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">Daftar Mata Pelajaran</h2>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Kode</th><th>Nama</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($subjects as $subject)
                                    <tr wire:key="sub-row-{{ $subject->id }}">
                                        <td class="fw-semibold">{{ $subject->code }}</td>
                                        <td>{{ $subject->name }}</td>
                                        <td><span class="badge {{ $subject->status->value === 'active' ? 'bg-info-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">{{ $subject->status->label() }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" wire:click="editSubject({{ $subject->id }})" class="btn btn-outline-primary btn-sm">Ubah</button>
                                            <button type="button" wire:click="toggleSubjectStatus({{ $subject->id }})" class="btn btn-outline-secondary btn-sm">{{ $subject->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" wire:click="deleteSubject({{ $subject->id }})" wire:confirm="Hapus mata pelajaran ini? Hanya mapel tanpa penugasan ujian yang dapat dihapus." class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-secondary text-center">Belum ada mata pelajaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @else
        @include('livewire.staff.partials.contextual-import')
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">{{ $editingStudentId ? 'Ubah Data Siswa' : 'Tambah Siswa' }}</h2>
                    <form wire:submit="saveStudent">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" class="form-control @error('studentName') is-invalid @enderror" wire:model="studentName">
                            @error('studentName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">NISN</label>
                            <input type="text" class="form-control @error('studentNisn') is-invalid @enderror" wire:model="studentNisn">
                            @error('studentNisn') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nomor Induk</label>
                            <input type="text" class="form-control @error('studentNumber') is-invalid @enderror" wire:model="studentNumber">
                            @error('studentNumber') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kelas</label>
                            <select class="form-select" wire:model="studentClassId">
                                <option value="">-- Tanpa Kelas --</option>
                                @foreach ($classes as $class)
                                    <option wire:key="stu-cls-{{ $class->id }}" value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="d-flex gap-2"><button type="submit" class="btn btn-primary flex-grow-1">{{ $editingStudentId ? 'Simpan Perubahan' : 'Simpan Siswa' }}</button>@if ($editingStudentId)<button type="button" wire:click="cancelEditStudent" class="btn btn-outline-secondary">Batal</button>@endif</div>
                    </form>
                </div>
            </div>
            <div class="col-12 col-lg-8">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">Daftar Siswa</h2>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Nama</th><th>NISN / No. Induk</th><th>Kelas</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($students as $student)
                                    <tr wire:key="stu-row-{{ $student->id }}">
                                        <td class="fw-semibold">{{ $student->name }}</td>
                                        <td class="small">{{ $student->nisn ?? '-' }} / {{ $student->student_number ?? '-' }}</td>
                                        <td class="small">{{ $student->schoolClass?->name ?? '-' }}</td>
                                        <td><span class="badge {{ $student->status->value === 'active' ? 'bg-info-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">{{ $student->status->label() }}</span></td>
                                        <td>
                                            <button type="button" wire:click="editStudent({{ $student->id }})" class="btn btn-outline-primary btn-sm">Ubah</button>
                                            <button type="button" wire:click="toggleStudentStatus({{ $student->id }})" class="btn btn-outline-secondary btn-sm">{{ $student->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" wire:click="deleteStudent({{ $student->id }})" wire:confirm="Hapus siswa ini secara permanen? Hanya siswa tanpa riwayat ujian atau penempatan yang dapat dihapus." class="btn btn-outline-danger btn-sm">Hapus</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-secondary text-center">Belum ada data siswa.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
