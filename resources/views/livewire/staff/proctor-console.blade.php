<div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Ruang Pengawasan &amp; Token</h1>
            <p class="text-secondary mb-0">Terbitkan/rotasi token 5 karakter (berlaku 30 menit), pantau peserta, dan kelola pemindahan ruang.</p>
        </div>
        <div style="min-width: 260px;">
            <select class="form-select" wire:model.live="selectedRoomId">
                <option value="">-- Pilih Ruang Ujian --</option>
                @foreach ($rooms as $room)
                    <option wire:key="pr-rm-{{ $room->id }}" value="{{ $room->id }}">{{ $room->sitting->exam->code }} · {{ $room->sitting->code }} · {{ $room->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if (session('proctor_notice'))
        <div class="alert alert-success small">{{ session('proctor_notice') }}</div>
    @endif

    @if ($selectedRoom)
        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-5">
                <div class="satu-card p-3 p-lg-4 h-100">
                    <h2 class="h6 fw-bold mb-2">Token Ruang (Rotasi 30 Menit)</h2>
                    <p class="small text-secondary mb-3">{{ $selectedRoom->name }} · Sesi {{ $selectedRoom->sitting->name }}</p>

                    @if ($issuedPlainToken !== '')
                        <div class="alert alert-primary text-center py-3 mb-3">
                            <div class="small text-uppercase fw-semibold">Token Aktif Ruang</div>
                            <div class="display-6 fw-bold tracking-wide my-1">{{ $issuedPlainToken }}</div>
                            <div class="small">Berlaku hingga: {{ $issuedExpiresAt }}</div>
                        </div>
                    @elseif ($activeToken)
                        <div class="alert alert-info small mb-3">
                            Token aktif sudah diterbitkan (berakhir {{ $activeToken->expires_at->format('d/m/Y H:i:s') }}). Klik rotasi untuk menerbitkan token baru.
                        </div>
                    @else
                        <div class="alert alert-warning small mb-3">Belum ada token aktif untuk ruang ini.</div>
                    @endif

                    <button type="button" wire:click="rotateToken" class="btn btn-primary w-100">Terbitkan / Rotasi Token Baru</button>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="satu-card p-3 p-lg-4 h-100">
                    <h2 class="h6 fw-bold mb-3">Pindahkan Peserta ke Ruang Lain (Histori Tersimpan)</h2>
                    <form wire:submit="moveStudent" class="row g-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Peserta di Ruang Ini</label>
                            <select class="form-select form-select-sm" wire:model="moveStudentId">
                                <option value="">-- Pilih Peserta --</option>
                                @foreach ($placements as $pl)
                                    <option wire:key="mv-st-{{ $pl->id }}" value="{{ $pl->student->id }}">{{ $pl->student->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Ruang Tujuan</label>
                            <select class="form-select form-select-sm @error('targetRoomId') is-invalid @enderror" wire:model="targetRoomId">
                                <option value="">-- Pilih Ruang Tujuan --</option>
                                @foreach ($allExamRooms as $rm)
                                    <option wire:key="mv-rm-{{ $rm->id }}" value="{{ $rm->id }}">{{ $rm->sitting->code }} · {{ $rm->name }}</option>
                                @endforeach
                            </select>
                            @error('targetRoomId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alasan Pemindahan</label>
                            <input type="text" class="form-control form-control-sm @error('moveReason') is-invalid @enderror" wire:model="moveReason" placeholder="Contoh: Perangkat bermasalah, pindah ke cadangan">
                            @error('moveReason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 mt-2">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Pindahkan Ruang</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="satu-card p-3 p-lg-4">
            <h2 class="h6 fw-bold mb-3">Monitoring Peserta di {{ $selectedRoom->name }} ({{ $placements->count() }})</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Siswa</th><th>Kelas</th><th>Status Pengerjaan &amp; Insiden</th></tr></thead>
                    <tbody>
                        @forelse ($placements as $pl)
                            <tr wire:key="mon-pl-{{ $pl->id }}">
                                <td class="fw-semibold">{{ $pl->student->name }}</td>
                                <td class="small">{{ $pl->student->schoolClass?->name ?? '-' }}</td>
                                <td class="small">
                                    @foreach ($pl->student->examAssignments as $ea)
                                        @foreach ($ea->attempts as $att)
                                            <span class="badge {{ $att->status->value === 'locked' ? 'bg-danger' : 'bg-info-subtle text-primary' }} me-1">
                                                {{ $att->examSubject->subject->name }}: {{ $att->status->label() }} (Tab: {{ $att->tab_switch_count }}x)
                                            </span>
                                        @endforeach
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-secondary">Belum ada peserta ditempatkan di ruang ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
