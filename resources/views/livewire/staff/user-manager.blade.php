<div>
    <h1 class="h3 fw-bold mb-1">Staf &amp; Hak Akses</h1>
    <p class="text-secondary mb-4">Kelola akun administrator, guru penanggung jawab mapel, dan pengawas ruang.</p>

    @if (session('user_notice'))
        <div class="alert alert-success small">{{ session('user_notice') }}</div>
    @endif
    @error('user_action')
        <div class="alert alert-danger small">{{ $message }}</div>
    @enderror

    <div class="row g-4">
        <div class="col-12 col-lg-4">
            <div class="satu-card p-3 p-lg-4">
                <h2 class="h6 fw-bold mb-3">Tambah Akun Staf</h2>
                <form wire:submit="createUser">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Sekolah</label>
                        @if (auth()->user()->isSuperAdmin())
                        <select class="form-select" wire:model="schoolId">
                            <option value="">-- Lintas Sekolah --</option>
                            @foreach ($schools as $school)
                                <option wire:key="usr-sch-{{ $school->id }}" value="{{ $school->id }}">{{ $school->name }}</option>
                            @endforeach
                        </select>
                        @else
                            <input type="text" class="form-control" value="{{ auth()->user()->school?->name ?? 'Sekolah belum ditetapkan' }}" disabled>
                        @endif
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nama</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" wire:model="email">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Password Awal</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" wire:model="password">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-block">Peran Staf</label>
                        @foreach ($roles as $role)
                            <div class="form-check form-check-inline" wire:key="role-chk-{{ $role->id }}">
                                <input class="form-check-input" type="checkbox" id="role-{{ $role->id }}" value="{{ $role->name }}" wire:model="selectedRoles">
                                <label class="form-check-label small" for="role-{{ $role->id }}">{{ $role->label }}</label>
                            </div>
                        @endforeach
                        @error('selectedRoles') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Buat Akun Staf</button>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="satu-card p-3 p-lg-4">
                <h2 class="h6 fw-bold mb-3">Daftar Akun Staf</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Nama &amp; Email</th><th>Sekolah</th><th>Peran</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($users as $staff)
                                <tr wire:key="usr-row-{{ $staff->id }}">
                                    <td>
                                        <div class="fw-semibold">{{ $staff->name }}</div>
                                        <div class="small text-secondary">{{ $staff->email }}</div>
                                    </td>
                                    <td class="small">{{ $staff->school?->code ?? 'Semua' }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($roles as $role)
                                                @php $assigned = $staff->roles->contains('id', $role->id); @endphp
                                                <button
                                                    type="button"
                                                    wire:key="toggle-r-{{ $staff->id }}-{{ $role->id }}"
                                                    wire:click="toggleRole({{ $staff->id }}, '{{ $role->name }}')"
                                                    class="btn btn-sm {{ $assigned ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                >
                                                    {{ $role->label }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>
                                        <button type="button" wire:click="toggleStatus({{ $staff->id }})" class="btn btn-sm {{ $staff->isActive() ? 'btn-outline-success' : 'btn-outline-danger' }}">
                                            {{ $staff->status->label() }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
