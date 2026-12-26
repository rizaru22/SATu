<div class="container py-4 py-lg-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <span class="badge bg-info-subtle text-primary mb-2">{{ $assignment->exam->code }} · {{ $assignment->exam->title }}</span>
            <h1 class="h3 fw-bold mb-1">Halo, {{ $assignment->student->name }}</h1>
            <p class="text-secondary small mb-0">
                Kelas: {{ $assignment->student->schoolClass?->name ?? '-' }}
                · Ruang: {{ $assignment->student->activeRoomAssignment?->room?->name ?? 'Belum ditempatkan' }}
            </p>
        </div>
        <button type="button" wire:click="logout" class="btn btn-outline-danger btn-sm">Keluar Peserta</button>
    </div>

    <div class="row g-3">
        @forelse ($examSubjects as $examSubject)
            @php
                $attempt = $attemptsBySubject->get($examSubject->id);
            @endphp
            <div class="col-12 col-md-6" wire:key="subject-{{ $examSubject->id }}">
                <div class="satu-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h2 class="h5 fw-bold mb-0">{{ $examSubject->subject->name }}</h2>
                            @if ($attempt)
                                <span class="badge {{ $attempt->status->value === 'locked' ? 'bg-danger' : 'bg-info-subtle text-primary' }}">
                                    {{ $attempt->status->label() }}
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">{{ $examSubject->status->label() }}</span>
                            @endif
                        </div>

                        <p class="small text-secondary mb-3">
                            Durasi: <strong>{{ $examSubject->duration_minutes }} menit</strong><br>
                            Jadwal:
                            {{ $examSubject->starts_at?->format('d/m/Y H:i') ?? 'Fleksibel' }}
                            @if ($examSubject->ends_at)
                                – {{ $examSubject->ends_at->format('d/m/Y H:i') }}
                            @endif
                        </p>

                        @if ($attempt && in_array($attempt->status->value, ['submitted', 'timed_out', 'graded'], true))
                            @if ($examSubject->resultsPublished())
                                <div class="alert alert-success py-2 small mb-3">
                                    Nilai Akhir: <strong>{{ $attempt->score_total ?? '0.00' }}</strong>
                                </div>
                            @else
                                <div class="alert alert-secondary py-2 small mb-3">
                                    Nilai menunggu publikasi guru mata pelajaran.
                                </div>
                            @endif
                        @endif
                    </div>

                    <div>
                        @if ($attempt && $attempt->status->value === 'in_progress')
                            <a href="{{ route('exam.attempt', $attempt) }}" class="btn btn-primary w-100">
                                Lanjutkan Pengerjaan
                            </a>
                        @elseif ($attempt && $attempt->status->value === 'locked')
                            <a href="{{ route('exam.attempt', $attempt) }}" class="btn btn-outline-danger w-100">
                                Sesi Terkunci — Lihat Status
                            </a>
                        @elseif ($attempt)
                            <a href="{{ route('exam.attempt', $attempt) }}" class="btn btn-outline-primary w-100">
                                Lihat Ringkasan Sesi
                            </a>
                        @elseif ($selectedExamSubjectId === $examSubject->id)
                            <form wire:submit="startWithToken" class="border-top pt-3 mt-2">
                                <label for="token-{{ $examSubject->id }}" class="form-label small fw-semibold">Token Ruang (5 karakter)</label>
                                <div class="input-group">
                                    <input
                                        id="token-{{ $examSubject->id }}"
                                        type="text"
                                        maxlength="5"
                                        class="form-control text-uppercase @error('roomToken') is-invalid @enderror"
                                        wire:model="roomToken"
                                        placeholder="ABC12"
                                        autofocus
                                    >
                                    <button type="submit" class="btn btn-primary">Mulai</button>
                                </div>
                                @error('roomToken')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </form>
                        @else
                            <button type="button" wire:click="selectSubject({{ $examSubject->id }})" class="btn btn-primary w-100">
                                Masukkan Token &amp; Mulai
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="satu-card p-4 text-center text-secondary">
                    Belum ada mata pelajaran ujian yang dijadwalkan untuk kelas Anda.
                </div>
            </div>
        @endforelse
    </div>
</div>
