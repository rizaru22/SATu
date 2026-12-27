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

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pertanyaan</label>
                        <div wire:ignore class="satu-rich-editor" data-satu-rich-editor data-field="prompt">
                            <div class="satu-rich-editor__input">{!! $prompt !!}</div>
                        </div>
                        @error('prompt') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div class="form-text">Gunakan toolbar untuk format teks atau menyisipkan gambar. Maksimal 4 MB per gambar.</div>
                    </div>

                    @if ($type === 'multiple_choice' || $type === 'multi_select')
                        @foreach (['A', 'B', 'C', 'D', 'E'] as $optionLetter)
                            @php($optionField = 'option'. $optionLetter)
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Opsi {{ $optionLetter }} {{ in_array($optionLetter, ['A', 'B'], true) ? '(wajib)' : '(opsional)' }}</label>
                                <div wire:ignore class="satu-rich-editor satu-rich-editor--option" data-satu-rich-editor data-field="{{ $optionField }}">
                                    <div class="satu-rich-editor__input">{!! $this->{$optionField} !!}</div>
                                </div>
                                @error($optionField) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        @endforeach

                        @if ($type === 'multiple_choice')
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kunci Jawaban</label>
                                <select class="form-select form-select-sm" wire:model="correctSingle">
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                    <option value="D">D</option>
                                    <option value="E">E</option>
                                </select>
                            </div>
                        @else
                            <div class="mb-3">
                                <label class="form-label small fw-semibold d-block">Kunci Jawaban (bisa lebih dari satu)</label>
                                @foreach (['A', 'B', 'C', 'D', 'E'] as $opt)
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
                        <div class="small fw-semibold mb-1 question-rich-content">{!! $q->prompt !!}</div>
                        @if (is_array($q->options))
                            <div class="small question-rich-content">
                                @foreach ($q->options as $option)
                                    <div class="mb-1"><strong>{{ $option['key'] ?? '' }}.</strong> {!! $option['label'] ?? '' !!}</div>
                                @endforeach
                            </div>
                        @endif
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

@assets
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <style>
        .satu-rich-editor .ql-editor { min-height: 110px; font-size: .95rem; }
        .satu-rich-editor--option .ql-editor { min-height: 64px; }
        .satu-rich-editor .ql-editor img, .question-rich-content img { max-width: 100%; height: auto; }
        .question-rich-content p:last-child { margin-bottom: 0; }
    </style>
@endassets

@script
<script>
    const initializeQuestionEditors = () => {
        if (!window.Quill) return;
        const componentRoot = $wire.$el;
        componentRoot.querySelectorAll('[data-satu-rich-editor]').forEach((wrapper) => {
            if (wrapper.dataset.initialized === 'true') return;
            wrapper.dataset.initialized = 'true';
            const field = wrapper.dataset.field;
            const input = wrapper.querySelector('.satu-rich-editor__input');
            const initialHtml = input.innerHTML;
            const quill = new Quill(input, {
                theme: 'snow',
                modules: {
                    toolbar: [
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ header: [2, 3, false] }],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        [{ align: [] }],
                        ['link', 'image'],
                        ['clean']
                    ]
                }
            });
            quill.root.innerHTML = initialHtml;
            quill.on('text-change', () => $wire.set(field, quill.root.innerHTML));
            quill.getModule('toolbar').addHandler('image', () => {
                const picker = document.createElement('input');
                picker.type = 'file';
                picker.accept = 'image/jpeg,image/png,image/webp,image/gif';
                picker.click();
                picker.addEventListener('change', async () => {
                    const file = picker.files?.[0];
                    if (!file) return;
                    if (file.size > 4 * 1024 * 1024) {
                        alert('Ukuran gambar maksimal 4 MB.');
                        return;
                    }
                    const form = new FormData();
                    form.append('image', file);
                    try {
                        const response = await fetch(@js(route('staff.questions.images.store')), {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                            body: form
                        });
                        if (!response.ok) throw new Error('Gagal mengunggah gambar.');
                        const data = await response.json();
                        const range = quill.getSelection(true);
                        quill.insertEmbed(range.index, 'image', data.url, 'user');
                        quill.setSelection(range.index + 1);
                    } catch (error) {
                        alert(error.message || 'Gagal mengunggah gambar.');
                    }
                }, { once: true });
            });
        });
    };
    initializeQuestionEditors();

    // Livewire inserts/removes the answer editors when the question type changes.
    // Initialize newly inserted Quill instances after each component morph.
    Livewire.hook('morph.updated', ({ component }) => {
        if (component.id === $wire.__instance.id) {
            initializeQuestionEditors();
        }
    });

    $wire.$on('question-editor-reset', () => {
        $wire.$el.querySelectorAll('[data-satu-rich-editor] .ql-editor').forEach((editor) => {
            editor.innerHTML = '<p><br></p>';
        });
    });
</script>
@endscript
