<div>
    <h1 class="h3 fw-bold mb-1">Impor CSV UTF-8</h1>
    <p class="text-secondary mb-4">Unggah berkas CSV, tinjau pratinjau validasi baris, lalu konfirmasi sebelum data ditulis.</p>

    @if (session('import_notice'))
        <div class="alert alert-success small">{{ session('import_notice') }}</div>
    @endif

    <div class="satu-card p-3 p-lg-4 mb-4">
        <form wire:submit="preview" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold">Sekolah</label>
                <select class="form-select" wire:model="schoolId">
                    @foreach ($schools as $school)
                        <option wire:key="imp-sch-{{ $school->id }}" value="{{ $school->id }}">{{ $school->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold">Jenis Entitas</label>
                <select class="form-select" wire:model.live="entityType">
                    @foreach ($entityTypes as $type)
                        <option wire:key="imp-type-{{ $type->value }}" value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold">Berkas CSV UTF-8</label>
                <input type="file" class="form-control @error('csvFile') is-invalid @enderror" wire:model="csvFile" accept=".csv,.txt">
                @error('csvFile') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-primary w-100">Pratinjau</button>
            </div>
        </form>

        <div class="small text-secondary mt-3">
            Header wajib: <code>{{ implode(',', $expectedHeaders) }}</code>
        </div>
    </div>

    @if ($previewBatchId !== null)
        <div class="satu-card p-3 p-lg-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">
                    Hasil Validasi (Valid: {{ count($previewValidRows) }}, Kesalahan: {{ count($previewErrors) }})
                </h2>
                @if ($previewErrors === [] && $previewValidRows !== [])
                    <button type="button" wire:click="commit" class="btn btn-success">Konfirmasi &amp; Impor Sekarang</button>
                @endif
            </div>

            @if ($previewErrors !== [])
                <div class="alert alert-danger small">Terdapat kesalahan baris. Perbaiki berkas CSV dan unggah ulang; belum ada data yang disimpan.</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Baris</th><th>Kode</th><th>Pesan Kesalahan</th></tr></thead>
                        <tbody>
                            @foreach ($previewErrors as $err)
                                <tr wire:key="imp-err-{{ $loop->index }}">
                                    <td>{{ $err['row_number'] }}</td>
                                    <td>{{ $err['row_code'] ?? '-' }}</td>
                                    <td class="text-danger">{{ $err['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    <div class="satu-card p-3 p-lg-4">
        <h2 class="h6 fw-bold mb-3">Riwayat Impor</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Waktu</th><th>Sekolah</th><th>Entitas</th><th>Berkas</th><th>Valid / Error</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr wire:key="imp-b-{{ $batch->id }}">
                            <td class="small">{{ $batch->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="small">{{ $batch->school->code }}</td>
                            <td>{{ $batch->entity_type->label() }}</td>
                            <td class="small">{{ $batch->file_name }}</td>
                            <td class="small">{{ $batch->valid_rows }} / {{ $batch->invalid_rows }}</td>
                            <td><span class="badge bg-info-subtle text-primary">{{ $batch->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary">Belum ada riwayat impor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
