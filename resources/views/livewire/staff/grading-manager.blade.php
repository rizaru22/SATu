<div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Penilaian &amp; Publikasi Nilai</h1>
            <p class="text-secondary mb-0">Nilai jawaban uraian peserta dan kelola publikasi nilai ke portal peserta.</p>
        </div>
        <div style="min-width: 280px;">
            <select class="form-select" wire:model.live="selectedExamSubjectId">
                <option value="">-- Pilih Mapel Ujian --</option>
                @foreach ($examSubjects as $es)
                    <option wire:key="gr-es-{{ $es->id }}" value="{{ $es->id }}">{{ $es->exam->code }} · {{ $es->subject->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if (session('grading_notice'))
        <div class="alert alert-success small">{{ session('grading_notice') }}</div>
    @endif

    @if ($selectedSubject)
        <div class="satu-card p-3 mb-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <strong>{{ $selectedSubject->exam->title }} — {{ $selectedSubject->subject->name }}</strong>
                <div class="small text-secondary">
                    Status Publikasi:
                    @if ($selectedSubject->resultsPublished())
                        <span class="text-success fw-semibold">Dipublikasikan ({{ $selectedSubject->results_published_at?->format('d/m/Y H:i') }})</span>
                    @else
                        <span class="text-warning-emphasis fw-semibold">Tersembunyi dari Peserta</span>
                    @endif
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                @if ($selectedSubject->resultsPublished())
                    <button type="button" wire:click="unpublishResults" class="btn btn-outline-secondary btn-sm">Tarik Publikasi</button>
                @else
                    <button type="button" wire:click="publishResults" class="btn btn-success btn-sm">Publikasikan Nilai</button>
                @endif
            </div>
        </div>
        <div class="satu-card p-3 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-2">
                <div>
                    <strong class="small">Cetak Daftar Nilai</strong>
                    <div class="small text-secondary">Pilih kelas untuk mencetak nilai mapel ini. Setiap kelas dicetak terpisah.</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @forelse ($selectedSubject->classes as $class)
                        <div class="d-flex flex-wrap gap-1 align-items-center">
                            <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener"
                               href="{{ route('staff.grading.print', [$selectedSubject->id, $class->id]) }}">
                                <i class="bi bi-printer"></i> Cetak {{ $class->name }}
                            </a>
                            <a class="btn btn-outline-success btn-sm" target="_blank" rel="noopener"
                               href="{{ route('staff.grading.analysis', [$selectedSubject->id, $class->id]) }}">
                                <i class="bi bi-bar-chart"></i> Analisis {{ $class->name }}
                            </a>
                        </div>
                    @empty
                        <span class="small text-secondary">Belum ada kelas yang ditetapkan.</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="satu-card p-3 p-lg-4">
            <h2 class="h6 fw-bold mb-3">Daftar Pengerjaan Peserta ({{ $attempts->count() }})</h2>
            @forelse ($attempts as $attempt)
                <div class="border rounded-3 p-3 mb-3" wire:key="gr-att-{{ $attempt->id }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <strong>{{ $attempt->examAssignment->student->name }}</strong>
                            <span class="small text-secondary">({{ $attempt->examAssignment->student->schoolClass?->name ?? '-' }})</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-info-subtle text-primary">{{ $attempt->status->label() }}</span>
                            <span class="badge bg-primary">Total: {{ $attempt->score_total ?? '0.00' }}</span>
                        </div>
                    </div>

                    @foreach ($attempt->attemptQuestions as $aq)
                        @php
                            $ans = $aq->answer;
                            $qType = (string) ($aq->question_snapshot['type'] ?? '');
                        @endphp
                        @if ($ans && ($qType === 'essay' || $ans->grading_status->value === 'pending'))
                            <div class="bg-light rounded p-2 mt-2 small" wire:key="gr-ans-{{ $ans->id }}">
                                <div class="fw-semibold">Soal #{{ $aq->position }} (Maks {{ $aq->score_weight_snapshot }}): {{ $aq->question_snapshot['prompt'] ?? '' }}</div>
                                <div class="my-1">Jawaban: <em>{{ is_array($ans->answer_payload['value'] ?? null) ? implode(', ', $ans->answer_payload['value']) : ($ans->answer_payload['value'] ?? '-') }}</em></div>
                                <div class="d-flex align-items-center gap-2 mt-2">
                                    <input
                                        type="number"
                                        step="0.5"
                                        class="form-control form-control-sm"
                                        style="max-width: 140px;"
                                        wire:model="manualScores.{{ $ans->id }}"
                                        placeholder="Skor (0-{{ $aq->score_weight_snapshot }})"
                                    >
                                    <button type="button" wire:click="saveScore({{ $ans->id }})" class="btn btn-primary btn-sm">Simpan Nilai</button>
                                    <span class="text-secondary">Saat ini: {{ $ans->score_awarded ?? '-' }}</span>
                                </div>
                                @error('manualScores.'.$ans->id) <div class="text-danger mt-1">{{ $message }}</div> @enderror
                            </div>
                        @endif
                    @endforeach
                </div>
            @empty
                <p class="text-secondary mb-0">Belum ada peserta yang mengerjakan mapel ini.</p>
            @endforelse
        </div>
    @endif
</div>
