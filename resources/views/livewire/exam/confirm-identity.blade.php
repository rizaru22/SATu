<main class="auth-shell">
    <div class="auth-layout">
        <header class="auth-heading">
            <div class="auth-brand-mark" aria-hidden="true">S<span>A</span></div>
            <p class="auth-eyebrow text-primary">{{ $assignment->exam->title }}</p>
            <h1 class="auth-title">Konfirmasi Identitas</h1>
            <p class="auth-description text-secondary">Pastikan data peserta di bawah ini sesuai dengan kartu ujian Anda.</p>
        </header>

        <section class="auth-card card">
            <div class="card-body">
                <dl class="row mb-4 small">
                    <dt class="col-5 text-secondary">Nama Lengkap</dt>
                    <dd class="col-7 fw-bold mb-2">{{ $assignment->student->name }}</dd>

                    <dt class="col-5 text-secondary">NISN</dt>
                    <dd class="col-7 mb-2">{{ $assignment->student->nisn ?? '-' }}</dd>

                    <dt class="col-5 text-secondary">Nomor Induk</dt>
                    <dd class="col-7 mb-2">{{ $assignment->student->student_number ?? '-' }}</dd>

                    <dt class="col-5 text-secondary">Kelas</dt>
                    <dd class="col-7 mb-2">{{ $assignment->student->schoolClass?->name ?? '-' }}</dd>

                    <dt class="col-5 text-secondary">Ruang Ujian</dt>
                    <dd class="col-7 mb-2">
                        @if ($assignment->student->activeRoomAssignment)
                            {{ $assignment->student->activeRoomAssignment->room->name }}
                            ({{ $assignment->student->activeRoomAssignment->room->sitting->name }})
                        @else
                            <span class="text-warning-emphasis">Belum ditempatkan</span>
                        @endif
                    </dd>
                </dl>

                <button type="button" wire:click="confirm" class="btn btn-primary btn-lg w-100 auth-submit mb-2" wire:loading.attr="disabled">
                    Data Benar, Lanjutkan
                </button>
                <button type="button" wire:click="logout" class="btn btn-outline-secondary w-100">
                    Bukan Saya / Keluar
                </button>
            </div>
        </section>
    </div>
</main>
