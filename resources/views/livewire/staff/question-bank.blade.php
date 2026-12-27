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
        <div class="col-12 col-lg-6">
            <div class="satu-card p-3 p-lg-4 mb-4">
                <h2 class="h6 fw-bold mb-3">{{ $editingQuestionId ? "Ubah Soal #".$editingQuestionId : "Tambah Soal Baru" }}</h2>
                <form wire:submit="{{ $editingQuestionId ? 'updateQuestion' : 'addQuestion' }}">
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

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">{{ $editingQuestionId ? 'Simpan Perubahan' : 'Simpan Soal' }}</button>
                        @if ($editingQuestionId)
                            <button type="button" class="btn btn-outline-secondary" wire:click="cancelEdit">Batal</button>
                        @endif
                    </div>
                </form>
            </div>

            <div class="satu-card p-3 p-lg-4 mb-4">
                <h2 class="h6 fw-bold mb-2">Import Soal dari CSV</h2>
                <p class="small text-secondary">Pilih tipe soal, unduh template, isi data mulai baris ketiga, lalu unggah kembali. Baris contoh bertanda <code>__CONTOH__</code> otomatis dilewati.</p>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Jenis Soal</label>
                    <select class="form-select form-select-sm" wire:model="importType">
                        <option value="multiple_choice">Pilihan Ganda</option>
                        <option value="multi_select">Pilihan Ganda Kompleks</option>
                        <option value="short_answer">Isian Singkat</option>
                        <option value="essay">Essay</option>
                    </select>
                </div>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="downloadTemplate('multiple_choice')">Template PG</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="downloadTemplate('multi_select')">Template PG Kompleks</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="downloadTemplate('short_answer')">Template Isian</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="downloadTemplate('essay')">Template Essay</button>
                </div>
                <form wire:submit="importQuestions" class="border-top pt-3">
                    <label class="form-label small fw-semibold">File CSV (maksimal 5 MB)</label>
                    <input type="file" class="form-control form-control-sm" wire:model="importFile" accept=".csv,.txt">
                    @error('importFile') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    <div wire:loading wire:target="importFile" class="small text-secondary mt-1">Mengunggah file...</div>
                    <button type="submit" class="btn btn-primary btn-sm mt-3" wire:loading.attr="disabled" wire:target="importQuestions,importFile">Import Soal</button>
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

        <div class="col-12 col-lg-6">
            <div class="satu-card p-3 p-lg-4">
                <h2 class="h6 fw-bold mb-3">Daftar Soal Aktif ({{ $questions->count() }})</h2>
                @forelse ($questions as $q)
                    <div class="border rounded-3 p-3 mb-2" wire:key="q-card-{{ $q->id }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <span class="badge bg-info-subtle text-primary">#{{ $q->position ?? $loop->iteration }} · {{ $q->type->label() }} (Bobot {{ $q->score_weight }})</span>
                            <div class="d-flex gap-1 flex-shrink-0">
                                <button type="button" wire:click="editQuestion({{ $q->id }})" class="btn btn-outline-primary btn-sm">Ubah</button>
                                <button type="button" wire:click="deactivateQuestion({{ $q->id }})" class="btn btn-outline-danger btn-sm">Nonaktifkan</button>
                            </div>
                        </div>
                        <div class="small fw-semibold mb-1 question-rich-content">{!! $q->prompt !!}</div>
                        @if (is_array($q->options))
                            <div class="small question-rich-content">
                                @foreach ($q->options as $option)
                                    <div class="mb-1 question-option-line"><strong>{{ $option['key'] ?? '' }}.</strong> <span class="question-option-content">{!! $option['label'] ?? '' !!}</span></div>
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

    <dialog id="satu-math-dialog" class="satu-math-dialog">
        <h2 class="h6 fw-bold mb-2">Sisipkan Rumus Matematika</h2>
        <p class="small text-secondary mb-3">Ketik rumus menggunakan keyboard matematika. Contoh: pecahan, akar, integral, matriks, dan pangkat.</p>
        <math-field id="satu-math-field" math-virtual-keyboard-policy="manual" smart-mode="true"></math-field>
        <label class="form-check mt-3 mb-3">
            <input class="form-check-input" type="checkbox" id="satu-math-display">
            <span class="form-check-label small">Tampilkan sebagai rumus blok (baris tersendiri)</span>
        </label>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="satu-math-cancel">Batal</button>
            <button type="button" class="btn btn-primary btn-sm" id="satu-math-insert">Sisipkan Rumus</button>
        </div>
    </dialog>

</div>

@assets
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.22/dist/katex.min.css">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/katex@0.16.22/dist/katex.min.js"></script>
    <style>
        .satu-rich-editor .ql-editor { min-height: 110px; font-size: .95rem; }
        .satu-rich-editor--option .ql-editor { min-height: 64px; }
        .satu-rich-editor .ql-editor img, .question-rich-content img { max-width: 100%; height: auto; }
        .question-rich-content p:last-child { margin-bottom: 0; }
        .question-option-line { display: flex; align-items: baseline; gap: .35rem; }
        .question-option-line > strong { flex: 0 0 auto; }
        .question-option-content { min-width: 0; }
        .question-option-content > p { display: inline; margin: 0; }
        .question-option-content img { vertical-align: middle; }
        .ql-mathformula { width: 32px !important; }
        .ql-mathformula::after {
            content: "∑";
            display: inline-block;
            color: #444;
            font-family: Georgia, serif;
            font-size: 21px;
            font-weight: 700;
            line-height: 1;
        }
        .ql-mathformula:hover::after { color: #06c; }
        .satu-math-dialog { border: 0; border-radius: 12px; padding: 1.25rem; width: min(560px, calc(100vw - 2rem)); box-shadow: 0 1rem 3rem #0003; }
        .satu-math-dialog::backdrop { background: #0b253dcc; }
        .satu-math-dialog math-field { display: block; width: 100%; min-height: 64px; border: 1px solid #ced4da; border-radius: 8px; padding: 10px; font-size: 1.35rem; }
        /* Keep the virtual keyboard inside the dialog's top layer and hide its duplicate toggle. */
        .satu-math-dialog { overflow: visible; }
        .satu-math-dialog math-field::part(virtual-keyboard-toggle) { display: none; }
        .satu-math-dialog math-field::part(menu-toggle) { display: flex; }
        .satu-math-dialog { --keyboard-zindex: 10000; }
    </style>
@endassets


@script
<script>


    const renderQuestionMath = (root = document) => {
        if (!window.katex) return;
        root.querySelectorAll('[data-latex]').forEach((node) => {
            if (node.dataset.mathRendered === 'true') return;
            try {
                window.katex.render(node.dataset.latex || '', node, {
                    throwOnError: false,
                    displayMode: node.dataset.display === 'true',
                    strict: 'ignore'
                });
                node.dataset.mathRendered = 'true';
                node.classList.add('satu-math-rendered');
            } catch (error) {
                node.textContent = node.dataset.latex || '';
            }
        });
    };

    let activeMathQuill = null;
    let mathFieldReady = false;
    const loadMathLive = async () => {
        if (mathFieldReady) return;
        await import('https://esm.run/mathlive@0.109.0');
        mathFieldReady = true;
    };
    const openMathDialog = async (quill) => {
        try {
            await loadMathLive();
            const dialog = document.getElementById('satu-math-dialog');
            activeMathQuill = quill;
            const field = document.getElementById('satu-math-field');
            field.value = '';
            document.getElementById('satu-math-display').checked = false;
            // MathLive normally mounts its keyboard under <body>, behind native dialogs.
            // Mount it inside this dialog so it participates in the dialog top layer.
            window.mathVirtualKeyboard.container = dialog;
            dialog.showModal();
            field.focus();
            window.mathVirtualKeyboard.show();
        } catch (error) {
            alert('Editor rumus gagal dimuat. Periksa koneksi internet.');
        }
    };
    document.getElementById('satu-math-cancel').addEventListener('click', () => document.getElementById('satu-math-dialog').close());
    document.getElementById('satu-math-insert').addEventListener('click', () => {
        const field = document.getElementById('satu-math-field');
        const latex = field.value.trim();
        if (!latex || !activeMathQuill) return;
        const range = activeMathQuill.getSelection(true) || { index: activeMathQuill.getLength() - 1 };
        activeMathQuill.insertEmbed(range.index, 'mathformula', {
            latex,
            display: document.getElementById('satu-math-display').checked
        }, 'user');
        activeMathQuill.setSelection(range.index + 1, 0);
        document.getElementById('satu-math-dialog').close();
    });

    const initializeQuestionEditors = () => {
        if (!window.Quill) return;
        const componentRoot = $wire.$el;
        componentRoot.querySelectorAll('[data-satu-rich-editor]').forEach((wrapper) => {
            if (wrapper.dataset.initialized === 'true') return;
            wrapper.dataset.initialized = 'true';
            const field = wrapper.dataset.field;
            const input = wrapper.querySelector('.satu-rich-editor__input');
            const initialHtml = input.innerHTML;
            const FormulaBlot = Quill.import('blots/embed');
            class MathFormulaBlot extends FormulaBlot {
                static blotName = 'mathformula';
                static tagName = 'span';
                static className = 'satu-math-formula';
                static create(value) {
                    const node = super.create();
                    node.setAttribute('data-latex', value.latex);
                    if (value.display) node.setAttribute('data-display', 'true');
                    node.setAttribute('contenteditable', 'false');
                    if (window.katex) {
                        window.katex.render(value.latex, node, {
                            throwOnError: false,
                            displayMode: Boolean(value.display),
                            strict: 'ignore'
                        });
                    } else {
                        node.textContent = value.latex;
                    }
                    return node;
                }
                static formats(node) {
                    return { latex: node.getAttribute('data-latex') || '', display: node.getAttribute('data-display') === 'true' };
                }
                format(name, value) {
                    if (name === 'mathformula' && value) {
                        this.domNode.setAttribute('data-latex', value.latex);
                        this.domNode.setAttribute('data-display', value.display ? 'true' : 'false');
                    } else {
                        super.format(name, value);
                    }
                }
            }
            if (!Quill.imports['formats/mathformula']) Quill.register(MathFormulaBlot, true);

            const quill = new Quill(input, {
                theme: 'snow',
                modules: {
                    toolbar: {
                        container: [
                            ['bold', 'italic', 'underline', 'strike'],
                            [{ header: [2, 3, false] }],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            [{ align: [] }],
                            ['link', 'image', 'mathformula'],
                            ['clean']
                        ],
                        handlers: {
                            mathformula: () => openMathDialog(quill)
                        }
                    }
                }
            });
            quill.root.innerHTML = initialHtml;
            wrapper.__satuQuill = quill;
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
    renderQuestionMath($wire.$el);
    if (window.katex) requestAnimationFrame(() => renderQuestionMath($wire.$el));
    loadMathLive().catch(() => {});

    // Livewire inserts/removes the answer editors when the question type changes.
    // Initialize newly inserted Quill instances after each component morph.
    Livewire.hook('morph.updated', ({ component }) => {
        if (component.id === $wire.__instance.id) {
            initializeQuestionEditors();
            renderQuestionMath($wire.$el);
        }
    });

    $wire.$on('question-editor-load', (event) => {
        const fields = event.detail?.fields || event.fields || {};
        Object.entries(fields).forEach(([field, html]) => {
            const editor = $wire.$el.querySelector('[data-field="' + field + '"]');
            if (editor?.__satuQuill) editor.__satuQuill.root.innerHTML = html || '<p><br></p>';
        });
    });

    $wire.$on('question-editor-reset', () => {
        $wire.$el.querySelectorAll('[data-satu-rich-editor] .ql-editor').forEach((editor) => {
            editor.innerHTML = '<p><br></p>';
        });
    });
</script>
@endscript
