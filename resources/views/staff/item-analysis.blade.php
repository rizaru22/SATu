<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Analisis Butir Soal - {{ $examSubject->exam->title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; color: #17212b; font: 12px Arial, sans-serif; background: #fff; }
        .sheet { max-width: 1050px; margin: 0 auto; }
        h1, h2, p { margin: 0; }
        .heading { text-align: center; }
        .heading h1 { font-size: 18px; margin-bottom: 5px; }
        .heading h2 { font-size: 14px; font-weight: 600; }
        .rule { border: 0; border-top: 1px solid #333; margin: 16px 0; }
        .report-title { text-align: center; font-weight: 700; font-size: 16px; margin-bottom: 14px; }
        .meta { display: flex; justify-content: space-between; gap: 16px; margin-bottom: 12px; }
        .summary { border: 1px solid #ccd3d9; border-radius: 8px; padding: 12px; margin-bottom: 16px; }
        .question { border: 1px solid #d5dbe0; border-radius: 8px; padding: 12px; margin: 10px 0; break-inside: avoid; }
        .question-head { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
        .prompt { line-height: 1.5; overflow-wrap: anywhere; margin-bottom: 10px; }
        .prompt img { max-width: 100%; height: auto; }
        .bar { display: flex; width: 100%; height: 15px; overflow: hidden; border-radius: 4px; background: #e9ecef; margin: 8px 0; }
        .correct { background: #198754; }
        .incorrect { background: #dc3545; }
        .unanswered { background: #adb5bd; }
        .legend { display: flex; flex-wrap: wrap; gap: 14px; margin: 8px 0; color: #495057; }
        .dot { display: inline-block; width: 9px; height: 9px; border-radius: 2px; margin-right: 4px; }
        .stats { display: flex; flex-wrap: wrap; gap: 8px 18px; }
        .difficulty { font-weight: 700; }
        .actions { display: flex; justify-content: flex-end; margin-bottom: 16px; }
        button { border: 0; border-radius: 5px; background: #073b63; color: white; padding: 9px 16px; cursor: pointer; }
        .note { color: #555; font-size: 10px; line-height: 1.5; margin-top: 14px; }
        .foot { text-align: right; color: #666; font-size: 10px; margin-top: 12px; }
        @media print {
            body { padding: 0; }
            .sheet { max-width: none; }
            .actions { display: none; }
            @page { size: A4 portrait; margin: 12mm; }
        }
    </style>
    <script>
        window.MathJax = {
            tex: {
                inlineMath: [['
<body>
<div class="sheet">
    <div class="actions"><button onclick="window.print()">Cetak Analisis Soal</button></div>
    <header class="heading">
        <h1>{{ $examSubject->exam->title }}</h1>
        <h2>{{ $examSubject->exam->school->name }}</h2>
    </header>
    <hr class="rule">
    <div class="report-title">ANALISIS BUTIR SOAL</div>
    <div class="meta">
        <div><strong>Mata Pelajaran:</strong> {{ $examSubject->subject->name }}</div>
        <div><strong>Kelas:</strong> {{ $schoolClass->name }}</div>
        <div><strong>Peserta mengumpulkan:</strong> {{ $attemptCount }} siswa</div>
    </div>
    <div class="summary">
        <strong>Interpretasi tingkat kesulitan</strong>
        <div class="legend">
            <span><i class="dot" style="background:#198754"></i>Mudah: 70–100%</span>
            <span><i class="dot" style="background:#d6a100"></i>Sedang: 30–69,9%</span>
            <span><i class="dot" style="background:#dc3545"></i>Sulit: di bawah 30%</span>
        </div>
        <div class="note">Indeks kesulitan = jumlah jawaban benar ÷ (jawaban benar + salah) × 100%. Jawaban kosong tidak masuk penyebut. Butir esai atau yang belum dinilai ditandai belum cukup data.</div>
    </div>

    @forelse ($questions as $question)
        @php
            $denominator = max(1, $question['correct'] + $question['incorrect'] + $question['unanswered']);
            $correctWidth = $question['correct'] / $denominator * 100;
            $incorrectWidth = $question['incorrect'] / $denominator * 100;
            $unansweredWidth = $question['unanswered'] / $denominator * 100;
        @endphp
        <section class="question">
            <div class="question-head">
                <strong>Soal #{{ $question['position'] }} · {{ strtoupper(str_replace('_', ' ', $question['type'])) }}</strong>
                <span class="difficulty">{{ $question['difficulty_label'] }}@if ($question['difficulty_percent'] !== null) ({{ number_format($question['difficulty_percent'], 1, ',', '.') }}%)@endif</span>
            </div>
            <div class="prompt">{!! $question['prompt'] !!}</div>
            <div class="bar" aria-label="Distribusi jawaban">
                @if ($correctWidth > 0)<span class="correct" style="width:{{ $correctWidth }}%"></span>@endif
                @if ($incorrectWidth > 0)<span class="incorrect" style="width:{{ $incorrectWidth }}%"></span>@endif
                @if ($unansweredWidth > 0)<span class="unanswered" style="width:{{ $unansweredWidth }}%"></span>@endif
            </div>
            <div class="stats">
                <span><i class="dot" style="background:#198754"></i>Benar: <strong>{{ $question['correct'] }}</strong></span>
                <span><i class="dot" style="background:#dc3545"></i>Salah: <strong>{{ $question['incorrect'] }}</strong></span>
                <span><i class="dot" style="background:#adb5bd"></i>Kosong: <strong>{{ $question['unanswered'] }}</strong></span>
                @if ($question['pending'] > 0)
                    <span>Belum dinilai: <strong>{{ $question['pending'] }}</strong></span>
                @endif
                @if ($question['is_essay'])
                    <span>Soal esai: tidak dihitung dalam indeks benar/salah.</span>
                @endif
                <span>Respons tercatat: <strong>{{ $question['total'] }}</strong></span>
            </div>
        </section>
    @empty
        <p>Belum ada data pengerjaan yang dapat dianalisis untuk kelas ini.</p>
    @endforelse

    <p class="note"><strong>Catatan:</strong> Indeks kesulitan menunjukkan proporsi siswa yang menjawab benar, bukan ukuran mutu soal secara menyeluruh. Untuk analisis kualitas butir yang lebih lengkap, diperlukan analisis daya pembeda dan efektivitas pengecoh. Hasil ini dihitung dari jawaban pada percobaan yang sudah dikumpulkan.</p>
    <div class="foot">Dicetak: {{ $printedAt->format('d/m/Y H:i') }}</div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', async () => {
        const prompts = document.querySelectorAll('.prompt');

        prompts.forEach((prompt) => {
            const rawText = prompt.textContent.trim();
            const hasMathDelimiters = /\\\\\\(|\\\\\\)|\\\\\\[|\\\\\\]|\\$/.test(rawText);
            const looksLikeBareLatex = /^\\\\[a-zA-Z]+/.test(rawText)
                && !hasMathDelimiters
                && !prompt.querySelector('img, table, video, iframe');

            // Beberapa soal menyimpan ekspresi LaTeX tanpa delimiter.
            // Bungkus hanya jika seluruh isi prompt berupa ekspresi, bukan kalimat biasa.
            if (looksLikeBareLatex && prompt.children.length === 0) {
                prompt.textContent = '\\\\(' + rawText + '\\\\)';
            }
        });

        if (window.MathJax?.typesetPromise) {
            await window.MathJax.startup.promise;
            await window.MathJax.typesetPromise(Array.from(prompts));
        }
    });
</script>
</body>
</html>
, '
<body>
<div class="sheet">
    <div class="actions"><button onclick="window.print()">Cetak Analisis Soal</button></div>
    <header class="heading">
        <h1>{{ $examSubject->exam->title }}</h1>
        <h2>{{ $examSubject->exam->school->name }}</h2>
    </header>
    <hr class="rule">
    <div class="report-title">ANALISIS BUTIR SOAL</div>
    <div class="meta">
        <div><strong>Mata Pelajaran:</strong> {{ $examSubject->subject->name }}</div>
        <div><strong>Kelas:</strong> {{ $schoolClass->name }}</div>
        <div><strong>Peserta mengumpulkan:</strong> {{ $attemptCount }} siswa</div>
    </div>
    <div class="summary">
        <strong>Interpretasi tingkat kesulitan</strong>
        <div class="legend">
            <span><i class="dot" style="background:#198754"></i>Mudah: 70–100%</span>
            <span><i class="dot" style="background:#d6a100"></i>Sedang: 30–69,9%</span>
            <span><i class="dot" style="background:#dc3545"></i>Sulit: di bawah 30%</span>
        </div>
        <div class="note">Indeks kesulitan = jumlah jawaban benar ÷ (jawaban benar + salah) × 100%. Jawaban kosong tidak masuk penyebut. Butir esai atau yang belum dinilai ditandai belum cukup data.</div>
    </div>

    @forelse ($questions as $question)
        @php
            $denominator = max(1, $question['correct'] + $question['incorrect'] + $question['unanswered']);
            $correctWidth = $question['correct'] / $denominator * 100;
            $incorrectWidth = $question['incorrect'] / $denominator * 100;
            $unansweredWidth = $question['unanswered'] / $denominator * 100;
        @endphp
        <section class="question">
            <div class="question-head">
                <strong>Soal #{{ $question['position'] }} · {{ strtoupper(str_replace('_', ' ', $question['type'])) }}</strong>
                <span class="difficulty">{{ $question['difficulty_label'] }}@if ($question['difficulty_percent'] !== null) ({{ number_format($question['difficulty_percent'], 1, ',', '.') }}%)@endif</span>
            </div>
            <div class="prompt">{!! $question['prompt'] !!}</div>
            <div class="bar" aria-label="Distribusi jawaban">
                @if ($correctWidth > 0)<span class="correct" style="width:{{ $correctWidth }}%"></span>@endif
                @if ($incorrectWidth > 0)<span class="incorrect" style="width:{{ $incorrectWidth }}%"></span>@endif
                @if ($unansweredWidth > 0)<span class="unanswered" style="width:{{ $unansweredWidth }}%"></span>@endif
            </div>
            <div class="stats">
                <span><i class="dot" style="background:#198754"></i>Benar: <strong>{{ $question['correct'] }}</strong></span>
                <span><i class="dot" style="background:#dc3545"></i>Salah: <strong>{{ $question['incorrect'] }}</strong></span>
                <span><i class="dot" style="background:#adb5bd"></i>Kosong: <strong>{{ $question['unanswered'] }}</strong></span>
                @if ($question['pending'] > 0)
                    <span>Belum dinilai: <strong>{{ $question['pending'] }}</strong></span>
                @endif
                @if ($question['is_essay'])
                    <span>Soal esai: tidak dihitung dalam indeks benar/salah.</span>
                @endif
                <span>Respons tercatat: <strong>{{ $question['total'] }}</strong></span>
            </div>
        </section>
    @empty
        <p>Belum ada data pengerjaan yang dapat dianalisis untuk kelas ini.</p>
    @endforelse

    <p class="note"><strong>Catatan:</strong> Indeks kesulitan menunjukkan proporsi siswa yang menjawab benar, bukan ukuran mutu soal secara menyeluruh. Untuk analisis kualitas butir yang lebih lengkap, diperlukan analisis daya pembeda dan efektivitas pengecoh. Hasil ini dihitung dari jawaban pada percobaan yang sudah dikumpulkan.</p>
    <div class="foot">Dicetak: {{ $printedAt->format('d/m/Y H:i') }}</div>
</div>
</body>
</html>
], ['\\\\(', '\\\\)']],
                displayMath: [['$', '$'], ['\\\\[', '\\\\]']],
                processEscapes: true
            },
            options: {
                skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code']
            },
            startup: { typeset: false }
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
</head>
<body>
<div class="sheet">
    <div class="actions"><button onclick="window.print()">Cetak Analisis Soal</button></div>
    <header class="heading">
        <h1>{{ $examSubject->exam->title }}</h1>
        <h2>{{ $examSubject->exam->school->name }}</h2>
    </header>
    <hr class="rule">
    <div class="report-title">ANALISIS BUTIR SOAL</div>
    <div class="meta">
        <div><strong>Mata Pelajaran:</strong> {{ $examSubject->subject->name }}</div>
        <div><strong>Kelas:</strong> {{ $schoolClass->name }}</div>
        <div><strong>Peserta mengumpulkan:</strong> {{ $attemptCount }} siswa</div>
    </div>
    <div class="summary">
        <strong>Interpretasi tingkat kesulitan</strong>
        <div class="legend">
            <span><i class="dot" style="background:#198754"></i>Mudah: 70–100%</span>
            <span><i class="dot" style="background:#d6a100"></i>Sedang: 30–69,9%</span>
            <span><i class="dot" style="background:#dc3545"></i>Sulit: di bawah 30%</span>
        </div>
        <div class="note">Indeks kesulitan = jumlah jawaban benar ÷ (jawaban benar + salah) × 100%. Jawaban kosong tidak masuk penyebut. Butir esai atau yang belum dinilai ditandai belum cukup data.</div>
    </div>

    @forelse ($questions as $question)
        @php
            $denominator = max(1, $question['correct'] + $question['incorrect'] + $question['unanswered']);
            $correctWidth = $question['correct'] / $denominator * 100;
            $incorrectWidth = $question['incorrect'] / $denominator * 100;
            $unansweredWidth = $question['unanswered'] / $denominator * 100;
        @endphp
        <section class="question">
            <div class="question-head">
                <strong>Soal #{{ $question['position'] }} · {{ strtoupper(str_replace('_', ' ', $question['type'])) }}</strong>
                <span class="difficulty">{{ $question['difficulty_label'] }}@if ($question['difficulty_percent'] !== null) ({{ number_format($question['difficulty_percent'], 1, ',', '.') }}%)@endif</span>
            </div>
            <div class="prompt">{!! $question['prompt'] !!}</div>
            <div class="bar" aria-label="Distribusi jawaban">
                @if ($correctWidth > 0)<span class="correct" style="width:{{ $correctWidth }}%"></span>@endif
                @if ($incorrectWidth > 0)<span class="incorrect" style="width:{{ $incorrectWidth }}%"></span>@endif
                @if ($unansweredWidth > 0)<span class="unanswered" style="width:{{ $unansweredWidth }}%"></span>@endif
            </div>
            <div class="stats">
                <span><i class="dot" style="background:#198754"></i>Benar: <strong>{{ $question['correct'] }}</strong></span>
                <span><i class="dot" style="background:#dc3545"></i>Salah: <strong>{{ $question['incorrect'] }}</strong></span>
                <span><i class="dot" style="background:#adb5bd"></i>Kosong: <strong>{{ $question['unanswered'] }}</strong></span>
                @if ($question['pending'] > 0)
                    <span>Belum dinilai: <strong>{{ $question['pending'] }}</strong></span>
                @endif
                @if ($question['is_essay'])
                    <span>Soal esai: tidak dihitung dalam indeks benar/salah.</span>
                @endif
                <span>Respons tercatat: <strong>{{ $question['total'] }}</strong></span>
            </div>
        </section>
    @empty
        <p>Belum ada data pengerjaan yang dapat dianalisis untuk kelas ini.</p>
    @endforelse

    <p class="note"><strong>Catatan:</strong> Indeks kesulitan menunjukkan proporsi siswa yang menjawab benar, bukan ukuran mutu soal secara menyeluruh. Untuk analisis kualitas butir yang lebih lengkap, diperlukan analisis daya pembeda dan efektivitas pengecoh. Hasil ini dihitung dari jawaban pada percobaan yang sudah dikumpulkan.</p>
    <div class="foot">Dicetak: {{ $printedAt->format('d/m/Y H:i') }}</div>
</div>
</body>
</html>
