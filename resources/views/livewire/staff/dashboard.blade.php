<div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Dasbor SATu</h1>
            <p class="text-secondary mb-0">
                Selamat datang, {{ $user?->name }}.
                @if ($user?->school)
                    Sekolah aktif: <strong>{{ $user->school->name }}</strong>
                @endif
            </p>
        </div>
        <a href="{{ route('exam.login') }}" class="btn btn-outline-primary btn-sm">Buka Portal Peserta</a>
    </div>

    @if ($user && $user->roles->isEmpty())
        <div class="alert alert-warning mb-4" role="alert">
            Akun Anda belum memiliki peran staf (`admin`, `teacher`, atau `proctor`). Hubungi administrator sekolah untuk menetapkan hak akses modul.
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="satu-card p-3 h-100">
                <div class="small text-secondary">Sekolah Terdaftar</div>
                <div class="h2 fw-bold mb-0 mt-1 text-primary">{{ $schoolCount }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="satu-card p-3 h-100">
                <div class="small text-secondary">Total Siswa</div>
                <div class="h2 fw-bold mb-0 mt-1 text-primary">{{ $studentCount }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="satu-card p-3 h-100">
                <div class="small text-secondary">Ujian Berlangsung</div>
                <div class="h2 fw-bold mb-0 mt-1 text-primary">{{ $activeExamCount }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="satu-card p-3 h-100">
                <div class="small text-secondary">Sesi Terkunci</div>
                <div class="h2 fw-bold mb-0 mt-1 {{ $lockedAttemptCount > 0 ? 'text-danger' : 'text-primary' }}">{{ $lockedAttemptCount }}</div>
            </div>
        </div>
    </div>

    <div class="satu-card p-3 p-lg-4">
        <h2 class="h5 fw-bold mb-3">Aktivitas &amp; Audit Terbaru</h2>
        @if ($recentEvents->isEmpty())
            <p class="text-secondary mb-0">Belum ada aktivitas sesi ujian tercatat.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Kejadian</th>
                            <th>Peserta</th>
                            <th>Aktor</th>
                            <th>Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentEvents as $event)
                            <tr>
                                <td class="small text-nowrap">{{ $event->occurred_at->format('d/m/Y H:i:s') }}</td>
                                <td><span class="badge bg-info-subtle text-primary">{{ $event->event_type->label() }}</span></td>
                                <td class="small">{{ $event->examAssignment?->student?->name ?? '-' }}</td>
                                <td class="small">{{ $event->actor?->name ?? 'Sistem' }}</td>
                                <td class="small text-secondary">{{ $event->reason ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
