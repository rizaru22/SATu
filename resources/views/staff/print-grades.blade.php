<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Nilai - {{ $examSubject->exam->title }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; color: #17212b; font: 12px Arial, sans-serif; }
        .sheet { max-width: 900px; margin: 0 auto; }
        h1, h2, p { margin: 0; }
        .heading { text-align: center; }
        .heading h1 { font-size: 18px; margin-bottom: 5px; }
        .heading h2 { font-size: 15px; font-weight: 600; }
        .rule { border: 0; border-top: 1px solid #333; margin: 18px 0; }
        .title { text-align: center; font-weight: 700; font-size: 15px; margin-bottom: 16px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #555; padding: 8px 10px; text-align: left; }
        .meta-table { width: auto; border-collapse: collapse; }
        .meta-table tr,
        .meta-table td { border: 0 !important; }
        .meta-table td { padding: 5px 8px; vertical-align: top; }
        .meta-table td:first-child { width: 130px; text-align: left; }
        .meta-table td:nth-child(2) { width: 15px; text-align: center; }
        .meta-table td:nth-child(3) { text-align: left; }
        th { background: #f0f2f4; }
        td:first-child, th:first-child { width: 48px; text-align: center; }
        td:nth-child(3), th:nth-child(3), td:nth-child(4), th:nth-child(4) { text-align: center; }
        .actions { display: flex; justify-content: flex-end; margin-bottom: 18px; }
        button { border: 0; border-radius: 5px; background: #073b63; color: white; padding: 9px 16px; cursor: pointer; }
        .foot { margin-top: 14px; color: #555; font-size: 10px; text-align: right; }
        @media print {
            body { padding: 0; }
            .sheet { max-width: none; }
            .actions { display: none; }
            th { background: #eee !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: A4 portrait; margin: 15mm; }
        }
        .align-left { text-align: left; }
    </style>
</head>
<body>
<div class="sheet">
    <div class="actions"><button onclick="window.print()">Cetak Daftar Nilai</button></div>
    <header class="heading">
        <h1>{{ $examSubject->exam->title }}</h1>
        <h2>{{ $examSubject->exam->school->name }}</h2>
    </header>
    <hr class="rule">
    <div class="title">DAFTAR NILAI</div>
    <div class="meta">
       
        <table class="meta-table">
            <tr>
                <td>Mata Pelajaran</td>
                <td>:</td>
                <td class="align-left">{{ $examSubject->subject->name }}</td>
            </tr>
            <tr>
                <td>Kelas</td>
                <td>:</td>
                <td class="align-left">{{ $schoolClass->name }}</td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td>:</td>
                <td class="align-left">{{ $dateExamined ?? '-' }}</td>
            </tr>
        </table>
    </div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Sisa Waktu</th>
                <th>Nilai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['remaining'] }}</td>
                    <td>{{ $row['score'] }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align:center">Belum ada peserta terdaftar pada kelas ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="foot">Dicetak: {{ $printedAt?->format('d/m/Y H:i') ?? '-' }}</div>
</div>
</body>
</html>
