<div class="d-flex justify-content-end mb-3">
    <button type="button" wire:click="openImport" class="btn btn-outline-primary btn-sm">
        <span class="me-1">↓</span> Impor {{ match ($tab) { 'schools' => 'Sekolah', 'classes' => 'Kelas', 'subjects' => 'Mapel', 'students' => 'Siswa', default => 'Data' } }} dari CSV
    </button>
</div>
@if ($importOpen)
    <div class="satu-card p-3 p-lg-4 mb-4 border border-primary-subtle">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-1">Impor {{ match ($tab) { 'schools' => 'Sekolah', 'classes' => 'Kelas', 'subjects' => 'Mata Pelajaran', 'students' => 'Siswa', default => 'Data' } }}</h2>
                <p class="small text-secondary mb-0">Unduh template, isi data, lalu unggah untuk diperiksa sebelum disimpan.</p>
            </div>
            <button type="button" wire:click="$set('importOpen', false)" class="btn btn-sm btn-outline-secondary">Tutup</button>
        </div>

        @if ($tab === 'students')
            <div class="row g-2 mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">Kelas tujuan</label>
                    <select class="form-select" wire:model.live="importTargetClassId">
                        <option value="">-- Pilih kelas tujuan --</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }} ({{ $class->code }})</option>
                        @endforeach
                    </select>
                    @error('importTargetClassId') <div class="text-danger small">{{ $message }}</div> @enderror
                    <div class="form-text">Semua siswa dari berkas ini akan dimasukkan ke kelas yang dipilih.</div>
                </div>
            </div>
        @endif

        <div class="d-flex flex-column flex-md-row align-items-md-end gap-3">
            <div class="flex-grow-1">
                <label class="form-label small fw-semibold">Berkas CSV UTF-8</label>
                <input type="file" class="form-control @error('importFile') is-invalid @enderror" wire:model="importFile" accept=".csv,.txt">
                @error('importFile') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button type="button" wire:click="downloadImportTemplate" class="btn btn-outline-primary" @if ($tab === 'students' && !$importTargetClassId) disabled @endif>Unduh Template CSV</button>
            <button type="button" wire:click="previewImport" class="btn btn-primary" @if ($tab === 'students' && !$importTargetClassId) disabled @endif>Pratinjau</button>
        </div>

        <div class="small text-secondary mt-3">
            Kolom template: <code>{{ implode(', ', $importHeaders) }}</code>
            @if ($tab === 'students')
                <div class="mt-1">Kelas tujuan sudah ditentukan di atas, jadi Anda tidak perlu mengisi atau mengingat kode kelas di CSV.</div>
            @elseif ($tab === 'schools')
                <div class="mt-1">Timezone boleh dikosongkan; nilai default adalah Asia/Jakarta.</div>
            @elseif ($tab === 'classes')
                <div class="mt-1">Tingkat kelas boleh dikosongkan.</div>
            @endif
            <div class="mt-1">Status dapat diisi <code>active</code> atau <code>inactive</code>; jika kosong dianggap <code>active</code>.</div>
        </div>

        @if ($importPreviewBatchId !== null)
            <hr>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-2">
                <div class="fw-semibold">Hasil pratinjau: {{ count($importPreviewRows) }} baris valid, {{ count($importPreviewErrors) }} kesalahan</div>
                @if ($importPreviewErrors === [] && $importPreviewRows !== [])
                    <button type="button" wire:click="commitImport" wire:confirm="Simpan seluruh data yang telah divalidasi?" class="btn btn-success">Konfirmasi &amp; Impor</button>
                @endif
            </div>
            @if ($importPreviewErrors !== [])
                <div class="alert alert-danger small mb-2">Perbaiki kesalahan berikut, lalu unggah ulang berkas. Belum ada data yang disimpan.</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Baris</th><th>Identitas</th><th>Kesalahan</th></tr></thead>
                        <tbody>
                            @foreach ($importPreviewErrors as $error)
                                <tr><td>{{ $error['row_number'] }}</td><td>{{ $error['row_code'] ?? '—' }}</td><td class="text-danger">{{ $error['message'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
@endif

@if ($importBatches->isNotEmpty())
    <div class="satu-card p-3 p-lg-4 mb-4">
        <h2 class="h6 fw-bold mb-3">Riwayat impor {{ match ($tab) { 'schools' => 'sekolah', 'classes' => 'kelas', 'subjects' => 'mata pelajaran', 'students' => 'siswa', default => 'data' } }}</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Waktu</th><th>Berkas</th><th>Baris valid</th><th>Kesalahan</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($importBatches->where('entity_type.value', match ($tab) { 'schools' => 'schools', 'classes' => 'classes', 'subjects' => 'subjects', 'students' => 'students', default => '' }) as $batch)
                        <tr>
                            <td class="small">{{ $batch->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="small">{{ $batch->file_name }}</td>
                            <td>{{ $batch->valid_rows }}</td>
                            <td>{{ $batch->invalid_rows }}</td>
                            <td><span class="badge bg-info-subtle text-primary">{{ $batch->status->label() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
