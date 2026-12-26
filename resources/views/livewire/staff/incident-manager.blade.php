<div>
    <h1 class="h3 fw-bold mb-1">Buka Kunci Sesi &amp; Audit Log</h1>
    <p class="text-secondary mb-4">Hanya administrator yang dapat membuka sesi terkunci dengan alasan wajib dan tercatat di audit.</p>

    @if (session('incident_notice'))
        <div class="alert alert-success small">{{ session('incident_notice') }}</div>
    @endif

    <div class="satu-card p-3 p-lg-4 mb-4">
        <h2 class="h5 fw-bold mb-3">Sesi Peserta Terkunci ({{ $lockedAttempts->count() }})</h2>
        @if ($lockedAttempts->isEmpty())
            <p class="text-secondary mb-0">Tidak ada sesi ujian yang terkunci saat ini.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Peserta</th><th>Ujian &amp; Mapel</th><th>Insiden Tab</th><th>Alasan &amp; Aksi Pembukaan</th></tr></thead>
                    <tbody>
                        @foreach ($lockedAttempts as $attempt)
                            <tr wire:key="lock-{{ $attempt->id }}">
                                <td>
                                    <div class="fw-semibold">{{ $attempt->examAssignment->student->name }}</div>
                                    <div class="small text-secondary">{{ $attempt->examAssignment->student->schoolClass?->name ?? '-' }}</div>
                                </td>
                                <td class="small">
                                    {{ $attempt->examAssignment->exam->code }} — {{ $attempt->examSubject->subject->name }}
                                </td>
                                <td><span class="badge bg-danger">{{ $attempt->tab_switch_count }}x</span></td>
                                <td style="min-width: 320px;">
                                    <div class="input-group input-group-sm">
                                        <input
                                            type="text"
                                            class="form-control @error('unlockReasons.'.$attempt->id) is-invalid @enderror"
                                            wire:model="unlockReasons.{{ $attempt->id }}"
                                            placeholder="Wajib isi alasan pembukaan sesi..."
                                        >
                                        <button type="button" wire:click="unlock({{ $attempt->id }})" class="btn btn-primary">Buka Sesi</button>
                                    </div>
                                    @error('unlockReasons.'.$attempt->id)
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="satu-card p-3 p-lg-4">
        <h2 class="h5 fw-bold mb-3">Log Kejadian Audit Terbaru</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Waktu</th><th>Kejadian</th><th>Peserta</th><th>Aktor</th><th>Alasan</th></tr></thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr wire:key="evt-{{ $event->id }}">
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
    </div>
</div>
