<div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Bank Soal &amp; Duplikasi</h1>
            <p class="text-secondary mb-0">Kelola soal Pilihan Ganda, PG Kompleks, Isian Singkat, dan Uraian per mapel ujian.</p>
        </div>
        <div style="min-width: 280px;">
            <select class="form-select" wire:model.live="selectedExamSubjectId">
                <option value="">-- Pilih Mapel Ujian --</option>
                @foreach ($examSubjects as $es)
                    <option wire:key="qb-es-{{ $es->id }}" value="{{ $es->id }}">{{ $es->exam->code }} · {{ $es->subject->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if (session('question_notice'))
        <div class="alert alert-success small">{{ session('question_notice') }}</div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="satu-card p-3 p-lg-4 mb-4">
                <h2 class="h6 fw-bold mb-3">Tambah Soal Baru</h2>
                <form wire:submit="addQuestion">
                    <div class="row g-2 mb-2">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Tipe Soal</label>
                            <select class="form-select" wire:model.live="type">
                                @foreach ($types as $t)
                                    <option wire:key="qt-{{ $t->value }}" value="{{ $t->value }}">{{ $t->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Bobot Skor</label>
                            <input type="number" step="0.5" class="form-control" wire:model="scoreWeight">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pertanyaan</label>
                        <textarea rows="3" class="form-control @error('prompt') is-invalid @enderror" wire:model="prompt"></textarea>
                        @error('prompt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    @if ($type === 'multiple_choice' || $type === 'multi_select')
                        <div class="mb-2"><input type="text" class="form-control form-control-sm" wire:model="optionA" placeholder="Opsi A (wajib)"></div>
                        <div class="mb-2"><input type="text" class="form-control form-control-sm" wire:model="optionB" placeholder="Opsi B (wajib)"></div>
                        <div class="mb-2"><input type="text" class="form-control form-control-sm" wire:model="optionC" placeholder="Opsi C"></div>
                        <div class="mb-2"><input type="text" class="form-control form-control-sm" wire:model="optionD" placeholder="Opsi D"></div>

                        @if ($type === 'multiple_choice')
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kunci Jawaban</label>
                                <select class="form-select form-select-sm" wire:model="correctSingle">
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                    <option value="D">D</option>
                                </select>
                            </div>
                        @else
                            <div class="mb-3">
                                <label class="form-label small fw-semibold d-block">Kunci Jawaban (bisa lebih dari satu)</label>
                                @foreach (['A', 'B', 'C', 'D'] as $opt)
                                    <div class="form-check form-check-inline" wire:key="cm-{{ $opt }}">
                                        <input class="form-check-input" type="checkbox" value="{{ $opt }}" wire:model="correctMulti" id="cm-{{ $opt }}">
                                        <label class="form-check-label small" for="cm-{{ $opt }}">{{ $opt }}</label>
                                    </div>
                                @endforeach
                                @error('correctMulti') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        @endif
                    @elseif ($type === 'short_answer')
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Kunci Jawaban Utama</label>
                            <input type="text" class="form-control form-control-sm" wire:model="shortAnswerPrimary">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jawaban Alternatif (pisahkan koma)</label>
                            <input type="text" class="form-control form-control-sm" wire:model="shortAnswerAlternatives" placeholder="contoh: DKI Jakarta, Kota Jakarta">
                        </div>
                    @endif

                    <button type="submit" class="btn btn-primary w-100">Simpan Soal</button>
                </form>
            </div>

            <div class="satu-card p-3 p-lg-4">
                <h2 class="h6 fw-bold mb-2">Duplikasi Soal dari Mapel Lain</h2>
                <form wire:submit="duplicateFrom" class="d-flex gap-2">
                    <select class="form-select form-select-sm @error('sourceExamSubjectId') is-invalid @enderror" wire:model="sourceExamSubjectId">
                        <option value="">-- Pilih Mapel Sumber --</option>
                        @foreach ($allExamSubjects as $src)
                            <option wire:key="src-es-{{ $src->id }}" value="{{ $src->id }}">{{ $src->exam->code }} · {{ $src->subject->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-outline-primary btn-sm flex-shrink-0">Duplikasi</button>
                </form>
                @error('sourceExamSubjectId') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="satu-card p-3 p-lg-4">
                <h2 class="h6 fw-bold mb-3">Daftar Soal Aktif ({{ $questions->count() }})</h2>
                @forelse ($questions as $q)
                    <div class="border rounded-3 p-3 mb-2" wire:key="q-card-{{ $q->id }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <span class="badge bg-info-subtle text-primary">#{{ $q->position ?? $loop->iteration }} · {{ $q->type->label() }} (Bobot {{ $q->score_weight }})</span>
                            <button type="button" wire:click="deactivateQuestion({{ $q->id }})" class="btn btn-outline-danger btn-sm">Nonaktifkan</button>
                        </div>
                        <div class="small fw-semibold mb-1">{{ $q->prompt }}</div>
                        @if ($q->copied_from_question_id)
                            <div class="small text-secondary">Salinan dari soal #{{ $q->copied_from_question_id }}</div>
                        @endif
                    </div>
                @empty
                    <p class="text-secondary mb-0">Belum ada soal pada mapel ujian yang dipilih.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
