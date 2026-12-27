<div>
    <style>
        .exam-page .exam-muted { color: #64748b; }
        .exam-page .exam-panel { border: 1px solid #e6ebf1; border-radius: 14px; background: #fff; }
        .exam-page .exam-panel-title { color: #183b5b; font-weight: 700; }
        .exam-page .exam-step { display:flex; align-items:center; gap:.65rem; padding:.8rem 1rem; border:1px solid #e5eaf0; border-radius:12px; background:#fff; color:#334155; text-decoration:none; height:100%; }
        .exam-page .exam-step:hover { border-color:#9bbbd5; background:#f7fbff; }
        .exam-page .exam-step-number { display:grid; place-items:center; width:28px; height:28px; flex:0 0 28px; border-radius:50%; background:#eaf2f8; color:#12456d; font-weight:700; font-size:.8rem; }
        .exam-page .form-label { color:#334155; }
.exam-page .participant-card { border:1.5px solid #334155; border-radius:7px; background:#fff; color:#172033; padding:16px 18px; min-height:220px; font-size:12px; break-inside:avoid; }
        .exam-page .participant-card__header { text-align:center; line-height:1.35; }
        .exam-page .participant-card__title { font-size:15px; font-weight:800; letter-spacing:.06em; }
        .exam-page .participant-card__exam { margin-top:3px; font-weight:700; font-size:13px; }
        .exam-page .participant-card__school { font-size:12px; font-weight:600; }
.exam-page .participant-card__exam-code { margin-top:2px; font-size:11px; font-weight:800; letter-spacing:.04em; color:#173b5b; }
        .exam-page .participant-card__divider { border-top:1px solid #64748b; margin:10px 0 12px; }
        .exam-page .participant-card__body { display:grid; gap:7px; }
        .exam-page .participant-card__row { display:grid; grid-template-columns:132px 10px minmax(0,1fr); gap:4px; align-items:start; }
        .exam-page .participant-card__row strong { font-weight:650; overflow-wrap:anywhere; }
        .exam-page .participant-card code { color:#172033; font-size:11px; }
        @media print {
            .exam-page .participant-card-grid { display:grid !important; grid-template-columns:1fr 1fr; gap:10px !important; }
            .exam-page .participant-card-grid > div { width:100% !important; max-width:none !important; }
            .exam-page .participant-card { min-height:0; padding:12px 14px; border:1px solid #222; }
            .exam-page .participant-card__row { grid-template-columns:120px 8px minmax(0,1fr); }
        }
        .exam-page .table thead th { color:#526579; font-size:.78rem; text-transform:uppercase; letter-spacing:.03em; font-weight:700; white-space:nowrap; }
        .exam-page .exam-details summary { cursor:pointer; list-style:none; }
        .exam-page .exam-details summary::-webkit-details-marker { display:none; }
        .exam-page .exam-details[open] summary { margin-bottom:1rem; }
        .exam-page .exam-details summary .summary-icon { transition:transform .2s; }
        .exam-page .exam-details[open] summary .summary-icon { transform:rotate(180deg); }
        @media (max-width: 767.98px) { .exam-page .exam-step { padding:.65rem; font-size:.85rem; } }

        @media print {
            @page { margin: 10mm; }
            html, body { background: #fff !important; }
            body * { visibility: hidden !important; }
            #participant-cards-print,
            #participant-cards-print * { visibility: visible !important; }
            #participant-cards-print .no-print { display: none !important; visibility: hidden !important; }
            #participant-cards-print {
                display: block !important;
                position: absolute !important;
                inset: 0 auto auto 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: 0 !important;
                box-shadow: none !important;
                background: #fff !important;
            }
            #participant-cards-print .participant-card-grid {
                display: grid !important;
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8mm !important;
                margin: 0 !important;
            }
            #participant-cards-print .participant-card-grid > div {
                width: 100% !important;
                max-width: none !important;
                padding: 0 !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            #participant-cards-print .participant-card {
                min-height: 0 !important;
                height: auto !important;
                padding: 4mm !important;
                border: 1px solid #222 !important;
                box-shadow: none !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
        }

    </style>
    <div class="exam-page">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-end gap-3 mb-4 no-print">
            <div>
                <div class="small fw-semibold text-primary mb-1">ADMINISTRATOR / PENGELOLAAN</div>
                <h1 class="h3 fw-bold mb-1">Pengelolaan Ujian</h1>
                <p class="exam-muted mb-0">Kelola ujian dari persiapan hingga kartu peserta dalam urutan yang jelas.</p>
            </div>
            <div class="bg-white border rounded-3 p-3" style="min-width:min(100%, 340px);">
                <label class="form-label small fw-semibold mb-1" for="selectedExam">Ujian yang sedang dikelola</label>
                <select id="selectedExam" class="form-select" wire:model.live="selectedExamId" aria-label="Pilih Ujian">
                    <option value="">-- Pilih Judul Ujian --</option>
                    @foreach ($exams as $exam)
                        <option wire:key="exm-opt-{{ $exam->id }}" value="{{ $exam->id }}">{{ $exam->code }} — {{ $exam->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if (session('exam_notice'))
            <div class="alert alert-success small no-print">{{ session('exam_notice') }}</div>
        @endif

        <div class="row g-3 mb-4 no-print">
            <div class="col-12 col-xl-4">
                <div class="exam-panel p-3 p-lg-4 h-100">
                    <details class="exam-details">
                        <summary class="d-flex justify-content-between align-items-center">
                            <span>
                                <span class="d-block small text-primary fw-semibold mb-1">MULAI DARI SINI</span>
                                <span class="exam-panel-title">Buat judul ujian baru</span>
                                <span class="d-block small exam-muted mt-1">Tambahkan ujian untuk mulai mengatur mapel dan peserta.</span>
                            </span>
                            <span class="summary-icon text-primary fs-5" aria-hidden="true">⌄</span>
                        </summary>
                        <form wire:submit="createExam">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Sekolah</label>
                                <select class="form-select" wire:model="selectedSchoolId">
                                    @foreach ($schools as $school)
                                        <option wire:key="ex-sch-{{ $school->id }}" value="{{ $school->id }}">{{ $school->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Kode Ujian</label>
                                    <input type="text" class="form-control text-uppercase @error('examCode') is-invalid @enderror" wire:model="examCode" placeholder="SAS-2026">
                                    @error('examCode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-7">
                                    <label class="form-label small fw-semibold">Tahun Ajaran</label>
                                    <input type="text" class="form-control" wire:model="academicYear" placeholder="2026/2027">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Judul Ujian</label>
                                <input type="text" class="form-control @error('examTitle') is-invalid @enderror" wire:model="examTitle" placeholder="Sumatif Akhir Semester">
                                @error('examTitle') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Periode</label>
                                    <input type="text" class="form-control" wire:model="period">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Batas Pindah Tab</label>
                                    <input type="number" min="1" max="10" class="form-control" wire:model="tabSwitchLimit">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Simpan judul ujian</button>
                        </form>
                    </details>
                </div>
            </div>
            <div class="col-12 col-xl-8">
                <div class="exam-panel p-3 p-lg-4 h-100">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="h6 exam-panel-title mb-1">Daftar ujian</h2>
                            <p class="small exam-muted mb-0">Pilih ujian untuk mengelola pengaturannya.</p>
                        </div>
                        <span class="badge rounded-pill text-bg-light">{{ $exams->count() }} ujian</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Kode &amp; judul</th><th>Tahun / periode</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($exams as $exam)
                                    <tr wire:key="exm-row-{{ $exam->id }}" class="{{ $selectedExamId === $exam->id ? 'table-primary' : '' }}">
                                        <td>
                                            <div class="fw-semibold">{{ $exam->title }}</div>
                                            <div class="small exam-muted">{{ $exam->code }} · {{ $exam->school->name }}</div>
                                        </td>
                                        <td class="small">{{ $exam->academic_year }}<br><span class="exam-muted">{{ $exam->period ?: '—' }}</span></td>
                                        <td>
                                            <select aria-label="Status {{ $exam->code }}" class="form-select form-select-sm" wire:change="updateExamStatus({{ $exam->id }}, $event.target.value)">
                                                @foreach (\App\Enums\ExamStatus::cases() as $st)
                                                    <option value="{{ $st->value }}" @selected($exam->status === $st)>{{ $st->label() }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-sm {{ $selectedExamId === $exam->id ? 'btn-primary' : 'btn-outline-primary' }}" wire:click="$set('selectedExamId', {{ $exam->id }})">
                                                {{ $selectedExamId === $exam->id ? 'Dipilih' : 'Kelola' }}
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada ujian. Buat judul ujian pertama untuk memulai.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    @if ($selectedExam)
        <section class="exam-panel p-3 p-lg-4 mb-4 no-print">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-3">
                <div>
                    <div class="small text-primary fw-semibold mb-1">UJIAN TERPILIH</div>
                    <h2 class="h5 fw-bold mb-1">{{ $selectedExam->title }}</h2>
                    <div class="small exam-muted">{{ $selectedExam->code }} · {{ $selectedExam->academic_year }} · {{ $selectedExam->period ?: 'Tanpa periode' }}</div>
                </div>
                <div class="text-md-end">
                    <span class="badge bg-primary-subtle text-primary">{{ $selectedExam->status->label() }}</span>
                    <div class="small exam-muted mt-1">Batas pindah tab: {{ $selectedExam->tab_switch_limit }} kali</div>
                </div>
            </div>
            <div class="row g-2">
                <div class="col-6 col-lg-3"><a class="exam-step" href="#exam-subjects"><span class="exam-step-number">1</span><span><strong class="d-block">Mapel &amp; kelas</strong><small class="exam-muted">Atur jadwal dan guru</small></span></a></div>
                <div class="col-6 col-lg-3"><a class="exam-step" href="#exam-rooms"><span class="exam-step-number">2</span><span><strong class="d-block">Sesi &amp; ruang</strong><small class="exam-muted">Buat sesi dan ruang</small></span></a></div>
                <div class="col-6 col-lg-3"><a class="exam-step" href="#exam-placement"><span class="exam-step-number">3</span><span><strong class="d-block">Penempatan</strong><small class="exam-muted">Tempatkan peserta</small></span></a></div>
                <div class="col-6 col-lg-3"><a class="exam-step" href="#exam-credentials"><span class="exam-step-number">4</span><span><strong class="d-block">Kartu peserta</strong><small class="exam-muted">Terbitkan kredensial</small></span></a></div>
            </div>
        </section>
        <div class="row g-4 mb-4 no-print">
            <div class="col-12">
                <div class="satu-card p-3 p-lg-4 mb-4" id="exam-subjects">
                    <div class="mb-3"><span class="small text-primary fw-semibold">TAHAP 1</span><h2 class="h6 fw-bold mb-1">Mata pelajaran &amp; kelas</h2><p class="small exam-muted mb-0">Tentukan mapel yang diujikan, guru, durasi, jadwal, dan kelas peserta.</p></div>
                    <form wire:submit="addExamSubject">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Mata Pelajaran</label>
                                <select class="form-select @error('subjectId') is-invalid @enderror" wire:model="subjectId">
                                    <option value="">-- Pilih --</option>
                                    @foreach ($subjects as $subject)
                                        <option wire:key="es-sub-{{ $subject->id }}" value="{{ $subject->id }}">{{ $subject->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Guru Mapel</label>
                                <select class="form-select" wire:model="teacherId">
                                    <option value="">-- Opsional --</option>
                                    @foreach ($teachers as $teacher)
                                        <option wire:key="es-t-{{ $teacher->id }}" value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Durasi (menit)</label>
                                <input type="number" class="form-control" wire:model="durationMinutes">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Mulai</label>
                                <input type="datetime-local" class="form-control" wire:model="subjectStartsAt">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Selesai</label>
                                <input type="datetime-local" class="form-control" wire:model="subjectEndsAt">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="shuffleQuestions" wire:model="shuffleQuestions">
                                    <label class="form-check-label small fw-semibold" for="shuffleQuestions">Acak urutan soal</label>
                                </div>
                                <div class="small text-secondary ms-4">Setiap peserta mendapat urutan soal yang diacak.</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="shuffleOptions" wire:model="shuffleOptions">
                                    <label class="form-check-label small fw-semibold" for="shuffleOptions">Acak urutan jawaban</label>
                                </div>
                                <div class="small text-secondary ms-4">Urutan opsi jawaban diacak pada setiap soal.</div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold d-block">Kelas Peserta (kosongkan untuk semua kelas)</label>
                            @foreach ($classes as $class)
                                <div class="form-check form-check-inline" wire:key="es-cls-{{ $class->id }}">
                                    <input class="form-check-input" type="checkbox" id="es-cls-{{ $class->id }}" value="{{ $class->id }}" wire:model="selectedClassIds">
                                    <label class="form-check-label small" for="es-cls-{{ $class->id }}">{{ $class->name }}</label>
                                </div>
                            @endforeach
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Mapel Ujian</button>
                    </form>
                </div>

                <div class="satu-card p-3 p-lg-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="h6 fw-bold mb-1">Mapel Terjadwal</h2>
                            <div class="small text-secondary">{{ $scheduledSubjectCounts['total'] }} mapel ditemukan · {{ $scheduledSubjectCounts['active'] }} berlangsung</div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12">
                            <input type="search" class="form-control form-control-sm" wire:model.live.debounce.350ms="scheduledSubjectSearch" placeholder="Cari nama atau kode mata pelajaran...">
                        </div>
                        <div class="col-6 col-xl-4">
                            <select class="form-select form-select-sm" wire:model.live="scheduledSubjectClassFilter">
                                <option value="">Semua kelas</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-xl-4">
                            <select class="form-select form-select-sm" wire:model.live="scheduledSubjectTeacherFilter">
                                <option value="">Semua guru</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-xl-4">
                            <select class="form-select form-select-sm" wire:model.live="scheduledSubjectStatusFilter">
                                <option value="">Semua status</option>
                                <option value="draft">Draf</option>
                                <option value="published">Terjadwal</option>
                                <option value="active">Berlangsung</option>
                                <option value="inactive">Nonaktif</option>
                                <option value="closed">Ditutup</option>
                                <option value="archived">Arsip</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-2">
                            <thead>
                                <tr>
                                    <th style="width:44px">No.</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Kode</th>
                                    <th>Kelas</th>
                                    <th>Guru</th>
                                    <th>Durasi</th>
                                    <th>Jadwal</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($scheduledSubjects as $index => $es)
                                    <tr wire:key="scheduled-subject-{{ $es->id }}">
                                        <td class="small text-secondary">{{ $scheduledSubjects->firstItem() + $index }}</td>
                                        <td class="small fw-semibold">{{ $es->subject->name }}</td>
                                        <td class="small"><code>{{ $es->subject->code }}</code></td>
                                        <td class="small">{{ $es->classes->pluck('name')->join(', ') ?: '-' }}</td>
                                        <td class="small">{{ $es->teacher?->name ?? '-' }}</td>
                                        <td class="small text-nowrap">{{ $es->duration_minutes }} menit</td>
                                        <td class="small text-nowrap">
                                            @if ($es->starts_at || $es->ends_at)
                                                {{ $es->starts_at?->format('d/m/Y H:i') ?? '—' }}<br>
                                                <span class="text-secondary">s.d. {{ $es->ends_at?->format('d/m/Y H:i') ?? '—' }}</span>
                                            @else
                                                <span class="text-secondary">Belum ditentukan</span>
                                            @endif
                                        </td>
                                        <td><span class="badge {{ $es->status->value === 'active' ? 'bg-success-subtle text-success' : ($es->status->value === 'inactive' ? 'bg-secondary-subtle text-secondary' : 'bg-info-subtle text-primary') }}">{{ $es->status->label() }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-outline-primary btn-sm" wire:click="editExamSubject({{ $es->id }})">Ubah</button>
                                            <button type="button" class="btn btn-sm {{ $es->status->value === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}" wire:click="toggleExamSubjectStatus({{ $es->id }})">
                                                {{ $es->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </td>
                                    </tr>
                                    @if ($editingExamSubjectId === $es->id)
                                        <tr wire:key="edit-scheduled-subject-{{ $es->id }}">
                                            <td colspan="9">
                                                <form wire:submit="updateExamSubject" class="border rounded-3 p-3 bg-light">
                                                    <div class="fw-semibold small mb-2">Ubah pengaturan: {{ $es->subject->name }}</div>
                                                    <div class="row g-2 mb-3">
                                                        <div class="col-12 col-md-6">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" role="switch" id="editShuffleQuestions-{{ $es->id }}" wire:model="editShuffleQuestions">
                                                                <label class="form-check-label small fw-semibold" for="editShuffleQuestions-{{ $es->id }}">Acak urutan soal</label>
                                                            </div>
                                                        </div>
                                                        <div class="col-12 col-md-6">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" role="switch" id="editShuffleOptions-{{ $es->id }}" wire:model="editShuffleOptions">
                                                                <label class="form-check-label small fw-semibold" for="editShuffleOptions-{{ $es->id }}">Acak urutan jawaban</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-12 col-md-4">
                                                            <label class="form-label small">Mata pelajaran</label>
                                                            <select class="form-select form-select-sm @error('subjectId') is-invalid @enderror" wire:model="editSubjectId">
                                                                @foreach ($subjects as $subject)
                                                                    <option value="{{ $subject->id }}">{{ $subject->code }} — {{ $subject->name }}</option>
                                                                @endforeach
                                                            </select>
                                                            @error('editSubjectId')<div class="text-danger small">{{ $message }}</div>@enderror
                                                        </div>
                                                        <div class="col-12 col-md-4">
                                                            <label class="form-label small">Guru pengampu</label>
                                                            <select class="form-select form-select-sm" wire:model="editTeacherId">
                                                                <option value="">-- Belum ditentukan --</option>
                                                                @foreach ($teachers as $teacher)
                                                                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-6 col-md-2">
                                                            <label class="form-label small">Durasi (menit)</label>
                                                            <input type="number" min="5" max="480" class="form-control form-control-sm" wire:model="editDurationMinutes">
                                                            @error('editDurationMinutes')<div class="text-danger small">{{ $message }}</div>@enderror
                                                        </div>
                                                        <div class="col-6 col-md-3">
                                                            <label class="form-label small">Mulai</label>
                                                            <input type="datetime-local" class="form-control form-control-sm" wire:model="editSubjectStartsAt">
                                                            @error('editSubjectStartsAt')<div class="text-danger small">{{ $message }}</div>@enderror
                                                        </div>
                                                        <div class="col-6 col-md-3">
                                                            <label class="form-label small">Selesai</label>
                                                            <input type="datetime-local" class="form-control form-control-sm" wire:model="editSubjectEndsAt">
                                                            @error('editSubjectEndsAt')<div class="text-danger small">{{ $message }}</div>@enderror
                                                        </div>
                                                    </div>
                                                    <div class="small fw-semibold mb-1">Kelas peserta</div>
                                                    <div class="d-flex flex-wrap gap-3 mb-3">
                                                        @foreach ($classes as $class)
                                                            <label class="form-check small mb-0">
                                                                <input class="form-check-input" type="checkbox" value="{{ $class->id }}" wire:model="editSelectedClassIds">
                                                                <span class="form-check-label">{{ $class->name }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        <button type="submit" class="btn btn-primary btn-sm">Simpan perubahan</button>
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="cancelEditExamSubject">Batal</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr><td colspan="9" class="text-center text-secondary small py-4">Tidak ada mapel yang sesuai dengan filter.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="small text-secondary">
                            @if ($scheduledSubjects->total() > 0)
                                Menampilkan {{ $scheduledSubjects->firstItem() }}–{{ $scheduledSubjects->lastItem() }} dari {{ $scheduledSubjects->total() }} mapel
                            @else
                                Belum ada data mapel.
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label class="small text-secondary" for="scheduled-subject-per-page">Baris</label>
                            <select id="scheduled-subject-per-page" class="form-select form-select-sm" style="width:76px" wire:model.live="scheduledSubjectPerPage">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-2">{{ $scheduledSubjects->links() }}</div>
                </div>
            </div>

            <div class="col-12">
                <div class="satu-card p-3 p-lg-4 mb-4" id="exam-rooms">
                    <div class="mb-3"><span class="small text-primary fw-semibold">TAHAP 2</span><h2 class="h6 fw-bold mb-1">Sesi &amp; ruang pelaksanaan</h2><p class="small exam-muted mb-0">Buat jadwal sesi terlebih dahulu, kemudian tambahkan ruang dan pengawas.</p></div>
                    <div class="small fw-semibold text-secondary mb-2">A. Buat sesi</div>
                    <form wire:submit="createSitting" class="row g-2 mb-3 pb-3 border-bottom">
                        <div class="col-4"><input type="text" class="form-control form-control-sm text-uppercase" wire:model="sittingCode" placeholder="Kode Sesi"></div>
                        <div class="col-8"><input type="text" class="form-control form-control-sm" wire:model="sittingName" placeholder="Nama Sesi"></div>
                        <div class="col-5"><input type="datetime-local" class="form-control form-control-sm" wire:model="sittingStartsAt"></div>
                        <div class="col-5"><input type="datetime-local" class="form-control form-control-sm" wire:model="sittingEndsAt"></div>
                        <div class="col-2"><button type="submit" class="btn btn-primary btn-sm w-100">+Sesi</button></div>
                    </form>

                    <div class="small fw-semibold text-secondary mb-2">B. Tambahkan ruang pada sesi</div>
                    <form wire:submit="createRoom" class="row g-2 mb-3 pb-3 border-bottom">
                        <div class="col-6">
                            <select class="form-select form-select-sm" wire:model="selectedSittingId">
                                <option value="">-- Pilih Sesi --</option>
                                @foreach ($selectedExam->examSittings as $sitting)
                                    <option wire:key="sit-opt-{{ $sitting->id }}" value="{{ $sitting->id }}">{{ $sitting->code }} — {{ $sitting->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-3"><input type="text" class="form-control form-control-sm text-uppercase" wire:model="roomCode" placeholder="Kode Ruang"></div>
                        <div class="col-3"><input type="number" class="form-control form-control-sm" wire:model="roomCapacity" placeholder="Kapasitas"></div>
                        <div class="col-5"><input type="text" class="form-control form-control-sm" wire:model="roomName" placeholder="Nama Ruang"></div>
                        <div class="col-5">
                            <select class="form-select form-select-sm" wire:model="proctorId">
                                <option value="">-- Pengawas --</option>
                                @foreach ($proctors as $proctor)
                                    <option wire:key="proc-opt-{{ $proctor->id }}" value="{{ $proctor->id }}">{{ $proctor->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-2"><button type="submit" class="btn btn-primary btn-sm w-100">+Ruang</button></div>
                    </form>

                    <div class="small fw-semibold text-secondary mb-2">C. Kelola sesi dan ruang</div>
                    <div class="list-group list-group-flush small mb-2">
                        @forelse ($selectedExam->examSittings as $sitting)
                            <div class="list-group-item px-0">
                                @if ($editingSittingId === $sitting->id)
                                    <form wire:submit="updateSitting" class="row g-2 align-items-center">
                                        <div class="col-12 col-md-2"><label class="form-label small mb-1">Kode sesi</label><input class="form-control form-control-sm text-uppercase" wire:model="editSittingCode" placeholder="Kode sesi"></div>
                                        <div class="col-12 col-md-3"><label class="form-label small mb-1">Nama sesi</label><input class="form-control form-control-sm" wire:model="editSittingName" placeholder="Nama sesi"></div>
                                        <div class="col-12 col-md-3"><label class="form-label small mb-1">Mulai</label><input type="datetime-local" class="form-control form-control-sm" wire:model="editSittingStartsAt"></div>
                                        <div class="col-12 col-md-3"><label class="form-label small mb-1">Selesai</label><input type="datetime-local" class="form-control form-control-sm" wire:model="editSittingEndsAt"></div>
                                        <div class="col-12 col-md-1 d-flex gap-1 align-items-end">
                                            <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                                            <button class="btn btn-outline-secondary btn-sm" type="button" wire:click="cancelEditSitting">Batal</button>
                                        </div>
                                        @error('editSittingCode')<div class="text-danger small">{{ $message }}</div>@enderror
                                        @error('editSittingName')<div class="text-danger small">{{ $message }}</div>@enderror
                                        @error('editSittingStartsAt')<div class="text-danger small">{{ $message }}</div>@enderror
                                        @error('editSittingEndsAt')<div class="text-danger small">{{ $message }}</div>@enderror
                                    </form>
                                @else
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <div><strong>{{ $sitting->code }}</strong> — {{ $sitting->name }}</div>
                                        <button type="button" class="btn btn-outline-primary btn-sm" wire:click="editSitting({{ $sitting->id }})">Ubah sesi</button>
                                    </div>
                                @endif

                                <div class="ms-3 mt-2">
                                    @forelse ($sitting->rooms as $room)
                                        <div class="py-2 border-top">
                                            @if ($editingRoomId === $room->id)
                                                <form wire:submit="updateRoom" class="row g-2 align-items-center">
                                                    <div class="col-12 col-md-3"><label class="form-label small mb-1">Kode ruang</label><input class="form-control form-control-sm text-uppercase" wire:model="editRoomCode" placeholder="Kode ruang"></div>
                                                    <div class="col-12 col-md-4"><label class="form-label small mb-1">Nama ruang</label><input class="form-control form-control-sm" wire:model="editRoomName" placeholder="Nama ruang"></div>
                                                    <div class="col-12 col-md-3"><label class="form-label small mb-1">Pengawas</label>
                                                        <select class="form-select form-select-sm" wire:model="editRoomProctorId">
                                                            <option value="">-- Tanpa pengawas --</option>
                                                            @foreach ($proctors as $proctor)
                                                                <option value="{{ $proctor->id }}">{{ $proctor->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-12 col-md-2 d-flex gap-1 align-items-end">
                                                        <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                                                        <button class="btn btn-outline-secondary btn-sm" type="button" wire:click="cancelEditRoom">Batal</button>
                                                    </div>
                                                    @error('editRoomCode')<div class="text-danger small">{{ $message }}</div>@enderror
                                                    @error('editRoomName')<div class="text-danger small">{{ $message }}</div>@enderror
                                                    @error('editRoomProctorId')<div class="text-danger small">{{ $message }}</div>@enderror
                                                </form>
                                            @else
                                                <div class="d-flex justify-content-between align-items-center gap-2">
                                                    <div>{{ $room->code }} — {{ $room->name }} <span class="text-secondary">({{ $room->studentAssignments->whereNull('ends_at')->count() }} peserta)</span></div>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="editRoom({{ $room->id }})">Ubah ruang</button>
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="text-secondary py-1">Belum ada ruang pada sesi ini.</div>
                                    @endforelse
                                </div>
                            </div>
                        @empty
                            <div class="text-secondary">Belum ada sesi yang dibuat.</div>
                        @endforelse
                    </div>

               
            </div>
        </div>
<!-- Tahap 3: Penempatan peserta -->
        <div class="row g-4 mb-4 no-print" id="exam-placement">
            <div class="col-12">
                <div class="satu-card p-3 p-lg-4">
                    <div class="mb-3">
                        <span class="small text-primary fw-semibold">TAHAP 3</span>
                        <h2 class="h6 fw-bold mb-1">Penempatan peserta</h2>
                        <p class="small exam-muted mb-0">Atur sesi dan ruang peserta secara individual maupun massal. Bagian ini menggunakan lebar penuh halaman.</p>
                    </div>
                    <div class="small fw-semibold text-secondary mb-2">Ringkasan kapasitas ruang</div>
                    <div class="row g-2 mb-3">
                        @foreach ($selectedExam->examSittings as $sitting)
                            @foreach ($sitting->rooms as $room)
                                @php($occupied = $room->studentAssignments->whereNull('ends_at')->count())
                                <div class="col-6 col-xl-4">
                                    <div class="border rounded-3 p-2 small">
                                        <div class="fw-semibold">{{ $sitting->name }} · {{ $room->code }}</div>
                                        <div class="text-secondary">{{ $room->name }}</div>
                                        <div class="mt-1"><strong>{{ $occupied }}</strong> / {{ $room->capacity ?? '∞' }} peserta</div>
                                        @if ($room->capacity !== null && $occupied >= $room->capacity)
                                            <span class="badge bg-danger-subtle text-danger">Penuh</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success">Tersedia</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <input type="search" class="form-control form-control-sm" wire:model.live.debounce.350ms="studentSearch" placeholder="Cari nama, NISN, atau nomor induk">
                        </div>
                        <div class="col-md-6">
                            <select class="form-select form-select-sm" wire:model.live="placementClassFilter">
                                <option value="">Semua kelas</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <form wire:submit="saveBulkPlacements" class="d-flex flex-wrap gap-2 align-items-center mb-3">
                        <span class="small text-secondary">Tempatkan peserta terpilih ke:</span>
                        <select class="form-select form-select-sm" style="max-width:260px" wire:model="placeRoomId">
                            <option value="">-- Pilih sesi & ruang --</option>
                            @foreach ($selectedExam->examSittings as $sitting)
                                @foreach ($sitting->rooms as $room)
                                    <option value="{{ $room->id }}">{{ $sitting->name }} · {{ $room->name }} ({{ $room->code }})</option>
                                @endforeach
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Terapkan ke Terpilih</button>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead><tr><th>Pilih</th><th>Peserta</th><th>Kelas</th><th>Sesi</th><th>Ruang</th><th>Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($students as $student)
                                    <tr wire:key="placement-row-{{ $student->id }}">
                                        <td><input class="form-check-input placement-check" type="checkbox" value="{{ $student->id }}" wire:model="selectedStudentIds"></td>
                                        <td><div class="fw-semibold small">{{ $student->name }}</div><div class="text-secondary small">{{ $student->nisn ?? $student->student_number ?? '-' }}</div></td>
                                        <td class="small">{{ $student->schoolClass?->name ?? '-' }}</td>
                                        <td>
                                            <select class="form-select form-select-sm" wire:model.live="placementSittingIds.{{ $student->id }}">
                                                <option value="">-- Pilih sesi --</option>
                                                @foreach ($selectedExam->examSittings as $sitting)
                                                    <option value="{{ $sitting->id }}" @selected(($placementSittingIds[$student->id] ?? $currentPlacements->get($student->id)?->room?->exam_sitting_id) == $sitting->id)>{{ $sitting->code }} — {{ $sitting->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            @php($selectedSittingId = $placementSittingIds[$student->id] ?? $currentPlacements->get($student->id)?->room?->exam_sitting_id)
                                            <select class="form-select form-select-sm" wire:model="placementRoomIds.{{ $student->id }}" @disabled(!$selectedSittingId)>
                                                <option value="">{{ $selectedSittingId ? '-- Pilih ruang --' : '-- Pilih sesi dahulu --' }}</option>
                                                @foreach ($selectedExam->examSittings as $sitting)
                                                    @if ($selectedSittingId == $sitting->id)
                                                        @foreach ($sitting->rooms as $room)
                                                            <option value="{{ $room->id }}" @selected(($placementRoomIds[$student->id] ?? $currentPlacements->get($student->id)?->exam_room_id) == $room->id)>{{ $room->code }} — {{ $room->name }}</option>
                                                        @endforeach
                                                    @endif
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><button type="button" class="btn btn-outline-primary btn-sm" wire:click="saveStudentPlacement({{ $student->id }})">Simpan</button></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-secondary small text-center">Tidak ada peserta yang cocok.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $students->links() }}
                </div>


                </div>
            </div>
        </div>
 <div class="row g-4 mb-4 no-print" id="exam-credentials">
            <div class="col-12">
                <div class="satu-card p-3 p-lg-4">
                    <div class="mb-3"><span class="small text-primary fw-semibold">TAHAP 4</span><h2 class="h6 fw-bold mb-1">Kredensial &amp; kartu peserta</h2><p class="small exam-muted mb-0">Terbitkan akun peserta setelah data ujian dan penempatan siap.</p></div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold mb-0">Kredensial &amp; Kartu Peserta</h2>
                        <div class="d-flex gap-2">
                            <button type="button" wire:click="printAllCards" class="btn btn-outline-secondary btn-sm">Muat / Cetak Semua Kartu</button>
                            <button type="button" wire:click="issueCredentials" class="btn btn-primary btn-sm">Terbitkan Kredensial Baru</button>
                        </div>
                    </div>
                    <div class="table-responsive" style="max-height: 240px; overflow-y: auto;">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Siswa</th><th>Username</th><th>Kartu / Password</th><th>Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($selectedExam->examAssignments as $ea)
                                    <tr wire:key="ea-row-{{ $ea->id }}">
                                        <td class="small">{{ $ea->student->name }}</td>
                                        <td class="small"><code>{{ $ea->username }}</code></td>
                                        <td class="small">{{ $ea->printable_password ? 'Siap dicetak' : 'Perlu reset password untuk cetak ulang' }}</td>
                                        <td>
                                            <button type="button" wire:click="resetParticipantPassword({{ $ea->id }})" class="btn btn-outline-secondary btn-sm">Reset Password</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-secondary small">Belum ada kredensial diterbitkan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @if ($printableCards !== [])
            <div class="row  mb-4 g-4">
                <div class="col-12">
                    <div class="satu-card p-3 p-lg-4" id="participant-cards-print">
                        <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <h2 class="h5 fw-bold mb-0">Kartu Peserta</h2>
                    <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Cetak Kartu</button>
                </div>
                <div class="row g-3 participant-card-grid">
                    @foreach ($printableCards as $card)
                        <div class="col-12 col-md-6" wire:key="card-{{ $card['assignment_id'] }}">
                            <article class="participant-card">
                                <header class="participant-card__header">
                                    <div class="participant-card__title">KARTU PESERTA</div>
                                    <div class="participant-card__exam">{{ $card['exam_title'] }}</div>
                                    <div class="participant-card__school">{{ $card['school_name'] }}</div>
                                    <div class="participant-card__exam-code">KODE UJIAN: {{ $card['exam_code'] }}</div>
                                </header>
                                <div class="participant-card__divider"></div>
                                <div class="participant-card__body">
                                    <div class="participant-card__row"><span>Nama</span><span>:</span><strong>{{ $card['student_name'] }} ({{ $card['class_name'] }})</strong></div>
                                    <div class="participant-card__row"><span>NISN / No. Induk</span><span>:</span><strong>{{ $card['nisn'] ?? '-' }} / {{ $card['student_number'] ?? '-' }}</strong></div>
                                    <div class="participant-card__row"><span>Username</span><span>:</span><strong><code>{{ $card['username'] }}</code></strong></div>
                                    <div class="participant-card__row"><span>Password</span><span>:</span><strong><code>{{ $card['password'] ?? 'Belum tersedia — reset password' }}</code></strong></div>
                                    <div class="participant-card__row"><span>Sesi</span><span>:</span><strong>{{ $card['sitting_name'] ?? '-' }}</strong></div>
                                    <div class="participant-card__row"><span>Ruang</span><span>:</span><strong>{{ $card['room_name'] ?? '-' }}</strong></div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
                        </div>
                    
                </div>
                
            </div>
        @endif
    @endif
</div>
