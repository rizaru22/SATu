<div class="container py-4">
<script>
    const satuRenderMath = (root = document) => {
        if (!window.katex) return;
        root.querySelectorAll('[data-latex]').forEach((node) => {
            const latex = node.dataset.latex || '';
            const display = node.dataset.display === 'true';
            if (node.dataset.renderedLatex === latex && node.dataset.renderedDisplay === String(display)) return;

            try {
                node.replaceChildren();
                window.katex.render(latex, node, {
                    throwOnError: false,
                    displayMode: display,
                    strict: 'ignore'
                });
                node.dataset.renderedLatex = latex;
                node.dataset.renderedDisplay = String(display);
                node.classList.add('satu-math-rendered');
            } catch (error) {
                node.textContent = latex;
                delete node.dataset.renderedLatex;
                delete node.dataset.renderedDisplay;
            }
        });
    };
    document.addEventListener('DOMContentLoaded', () => satuRenderMath(document));
    document.addEventListener('livewire:navigated', () => requestAnimationFrame(() => satuRenderMath(document)));
    const satuMathObserver = new MutationObserver(() => {
        requestAnimationFrame(() => satuRenderMath(document));
    });
    satuMathObserver.observe(document.documentElement, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['data-latex', 'data-display']
    });
    if (window.Livewire) {
        Livewire.hook('morph.updated', () => satuRenderMath(document));
    }
</script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.22/dist/katex.min.css">
<script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.22/dist/katex.min.js"></script>
<style>
    .satu-math-rendered[data-display="true"] { display: block; text-align: center; margin: .75rem 0; }
    .question-rich-content { min-width: 0; max-width: 100%; overflow-wrap: anywhere; word-break: break-word; }
    .question-option-content { display: inline; }
    .question-option-content p { display: inline; margin: 0; }
    .question-option-content p + p::before { content: " "; white-space: pre; }
    .question-rich-content img { display: inline-block; max-width: 100% !important; height: auto !important; object-fit: contain; }
    .question-rich-content table { display: block; max-width: 100%; overflow-x: auto; }
    .question-rich-content iframe, .question-rich-content video { max-width: 100%; }
    .question-rich-content pre { max-width: 100%; white-space: pre-wrap; overflow-wrap: anywhere; }
    .question-rich-content p:last-child { margin-bottom: 0; }
    .question-rich-content .katex-display { max-width: 100%; overflow-x: auto; overflow-y: hidden; }
    .satu-card { min-width: 0; }
</style>

    <div class="satu-card p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <div class="small text-secondary">{{ $attempt->examAssignment->exam->title }} · {{ $attempt->examAssignment->student->name }}</div>
            <h1 class="h5 fw-bold mb-0">{{ $attempt->examSubject->subject->name }}</h1>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if ($isInProgress && $attempt->deadline_at)
                <span
                    class="badge bg-primary-subtle text-primary px-3 py-2 satu-timer-badge"
                    id="satu-countdown"
                    data-deadline="{{ $attempt->deadline_at->timestamp }}"
                >
                    Sisa waktu: --:--:--
                </span>
            @endif
            <span class="badge {{ $isLocked ? 'bg-danger' : 'bg-info-subtle text-primary' }} px-3 py-2">
                {{ $attempt->status->label() }}
            </span>
            <a href="{{ route('exam.home') }}" class="btn btn-outline-secondary btn-sm">Daftar Mapel</a>
        </div>
    </div>

    @if ($isLocked)
        <div class="satu-card p-4 p-lg-5 text-center border-danger">
            <h2 class="h4 fw-bold text-danger mb-2">Sesi Ujian Terkunci</h2>
            <p class="text-secondary mb-3">
                Sistem mendeteksi perpindahan tab/jendela melebihi batas ({{ $attempt->tab_switch_count }} dari {{ $attempt->examAssignment->exam->tab_switch_limit }}).
                Hubungi pengawas atau administrator untuk membuka kembali sesi Anda.
            </p>
            <button type="button" wire:click="checkDeadline" class="btn btn-outline-primary">Periksa Status Sesi</button>
        </div>
    @elseif ($isFinished)
        <div class="satu-card p-4 p-lg-5 text-center">
            <h2 class="h4 fw-bold text-primary mb-2">Ujian Selesai ({{ $attempt->status->label() }})</h2>
            <p class="text-secondary mb-3">Jawaban Anda telah tersimpan pada {{ $attempt->submitted_at?->format('d/m/Y H:i:s') ?? '-' }}.</p>
            @if ($attempt->examSubject->resultsPublished())
                <div class="alert alert-success d-inline-block px-4 py-3 mb-3">
                    Nilai Akhir: <strong class="fs-4">{{ $attempt->score_total ?? '0.00' }}</strong>
                </div>
            @else
                <div class="alert alert-info d-inline-block px-4 py-2 mb-3">
                    Nilai akan ditampilkan setelah dipublikasikan oleh guru mata pelajaran.
                </div>
            @endif
            <div>
                <a href="{{ route('exam.home') }}" class="btn btn-primary">Kembali ke Daftar Mapel</a>
            </div>
        </div>
    @else
        @if ($attempt->tab_switch_count > 0)
            <div class="alert alert-warning mb-3" role="alert">
                <strong>Peringatan Pengawasan:</strong> Terdeteksi {{ $attempt->tab_switch_count }} kali perpindahan tab/jendela.
                Batas maksimal: {{ $attempt->examAssignment->exam->tab_switch_limit }} kali sebelum sesi dikunci otomatis.
            </div>
        @endif

        @error('answer')
            <div class="alert alert-danger mb-3">{{ $message }}</div>
        @enderror

        <div class="row g-4">
            <div class="col-12 col-lg-8">
                @if ($currentQuestion)
                    @php
                        $snapshot = $currentQuestion->question_snapshot;
                        $qType = (string) ($snapshot['type'] ?? 'multiple_choice');
                        $options = is_array($snapshot['options'] ?? null) ? $snapshot['options'] : [];
                    @endphp
                    <div class="satu-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <span class="fw-bold text-primary">Soal Nomor {{ $currentQuestion->position }}</span>
                            <span class="small text-secondary">{{ $saveNotice !== '' ? $saveNotice : 'Auto-save aktif' }}</span>
                        </div>

                        <div class="fs-5 mb-4 question-rich-content">{!! $snapshot['prompt'] ?? '' !!}</div>

                        @if ($qType === 'multiple_choice')
                            <div class="d-grid gap-2">
                                @foreach ($options as $opt)
                                    @php
                                        $optKey = (string) ($opt['key'] ?? '');
                                        $optLabel = (string) ($opt['label'] ?? '');
                                        $selected = $singleAnswer === $optKey;
                                    @endphp
                                    <button
                                        type="button"
                                        wire:key="opt-{{ $currentQuestion->id }}-{{ $optKey }}"
                                        wire:click="selectSingleOption('{{ $optKey }}')"
                                        class="btn text-start p-3 {{ $selected ? 'btn-primary' : 'btn-outline-secondary' }}"
                                    >
                                        <strong class="me-2">{{ $optKey }}.</strong> <span class="question-rich-content question-option-content">{!! $optLabel !!}</span>
                                    </button>
                                @endforeach
                            </div>
                        @elseif ($qType === 'multi_select')
                            <div class="d-grid gap-2">
                                @foreach ($options as $opt)
                                    @php
                                        $optKey = (string) ($opt['key'] ?? '');
                                        $optLabel = (string) ($opt['label'] ?? '');
                                        $selected = in_array($optKey, $multiAnswer, true);
                                    @endphp
                                    <button
                                        type="button"
                                        wire:key="mopt-{{ $currentQuestion->id }}-{{ $optKey }}"
                                        wire:click="toggleMultiOption('{{ $optKey }}')"
                                        class="btn text-start p-3 {{ $selected ? 'btn-primary' : 'btn-outline-secondary' }}"
                                    >
                                        <span class="me-2">{{ $selected ? '[✓]' : '[ ]' }}</span>
                                        <strong class="me-2">{{ $optKey }}.</strong> <span class="question-rich-content">{!! $optLabel !!}</span>
                                    </button>
                                @endforeach
                            </div>
                        @elseif ($qType === 'short_answer')
                            <div class="mb-3">
                                <label for="short-answer" class="form-label fw-semibold">Jawaban Singkat</label>
                                <div class="input-group">
                                    <input
                                        id="short-answer"
                                        type="text"
                                        class="form-control form-control-lg"
                                        wire:model="textAnswer"
                                        wire:change="saveTextAnswer"
                                        placeholder="Ketik jawaban singkat Anda..."
                                    >
                                    <button type="button" wire:click="saveTextAnswer" class="btn btn-primary">Simpan</button>
                                </div>
                            </div>
                        @else
                            <div class="mb-3">
                                <label for="essay-answer" class="form-label fw-semibold">Jawaban Uraian</label>
                                <textarea
                                    id="essay-answer"
                                    rows="6"
                                    class="form-control mb-2"
                                    wire:model="textAnswer"
                                    wire:change="saveTextAnswer"
                                    placeholder="Tulis jawaban uraian Anda..."
                                ></textarea>
                                <button type="button" wire:click="saveTextAnswer" class="btn btn-primary btn-sm">Simpan Jawaban</button>
                            </div>
                        @endif

                        <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                wire:click="goToQuestion({{ max(1, $currentPosition - 1) }})"
                                @disabled($currentPosition <= 1)
                            >
                                ← Sebelumnya
                            </button>
                            @if ($currentPosition < $questions->count())
                                <button
                                    type="button"
                                    class="btn btn-primary"
                                    wire:click="goToQuestion({{ $currentPosition + 1 }})"
                                >
                                    Berikutnya →
                                </button>
                            @else
                                <button
                                    type="button"
                                    class="btn btn-success"
                                    data-bs-toggle="modal"
                                    data-bs-target="#confirmSubmitModal"
                                >
                                    Kumpulkan Ujian
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-12 col-lg-4">
                <div class="satu-card p-3 p-lg-4">
                    <h2 class="h6 fw-bold mb-3">Navigasi Soal</h2>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        @foreach ($questions as $q)
                            @php
                                $val = $q->answer?->answer_payload['value'] ?? null;
                                $answered = is_array($val) ? $val !== [] : ($val !== null && trim((string) $val) !== '');
                                $isCurrent = $q->position === $currentPosition;
                            @endphp
                            <button
                                type="button"
                                wire:key="nav-q-{{ $q->id }}"
                                wire:click="goToQuestion({{ $q->position }})"
                                class="btn satu-q-btn {{ $isCurrent ? 'btn-primary' : ($answered ? 'btn-success' : 'btn-outline-secondary') }}"
                            >
                                {{ $q->position }}
                            </button>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        class="btn btn-success w-100"
                        data-bs-toggle="modal"
                        data-bs-target="#confirmSubmitModal"
                    >
                        Kumpulkan Ujian Sekarang
                    </button>
                </div>
            </div>
        </div>

        <div class="modal fade" id="confirmSubmitModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Konfirmasi Pengumpulan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        Setelah dikumpulkan, jawaban tidak dapat diubah lagi. Lanjutkan mengumpulkan ujian?
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-success" data-bs-dismiss="modal" wire:click="submitExam">Ya, Kumpulkan</button>
                    </div>
                </div>
            </div>
        </div>

        @script
        <script>
            const timerEl = document.getElementById('satu-countdown');
            if (timerEl) {
                const deadlineMs = Number(timerEl.dataset.deadline) * 1000;
                const updateTimer = () => {
                    const diff = Math.max(0, Math.floor((deadlineMs - Date.now()) / 1000));
                    const h = String(Math.floor(diff / 3600)).padStart(2, '0');
                    const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                    const s = String(diff % 60).padStart(2, '0');
                    timerEl.textContent = `Sisa waktu: ${h}:${m}:${s}`;
                    if (diff === 0) {
                        $wire.checkDeadline();
                    }
                };
                updateTimer();
                const timerInterval = setInterval(updateTimer, 1000);
                document.addEventListener('livewire:navigating', () => clearInterval(timerInterval), { once: true });
            }

            let lastIncidentAt = 0;
            const handleVisibilityIncident = () => {
                if (document.hidden) {
                    const now = Date.now();
                    if (now - lastIncidentAt > 1500) {
                        lastIncidentAt = now;
                        $wire.recordTabSwitch();
                    }
                }
            };
            document.addEventListener('visibilitychange', handleVisibilityIncident);
        </script>
        @endscript
    @endif
</div>
