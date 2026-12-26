<main class="auth-shell">
    <div class="auth-layout">
        <header class="auth-heading">
            <div class="auth-brand-mark" aria-hidden="true">S<span>A</span></div>
            <p class="auth-eyebrow text-primary">Sistem Asesmen Terpadu</p>
            <h1 class="auth-title">Pilih ujian</h1>
            <p class="auth-description text-secondary">Pilih ujian yang terhubung dengan kredensial peserta Anda.</p>
        </header>

        <section class="auth-card card">
            <div class="card-body">
                <div class="mb-3">
                    <div class="small text-secondary">Peserta</div>
                    <div class="fw-bold">{{ $assignment->student->name }}</div>
                    <div class="small text-secondary">{{ $assignment->student->schoolClass?->name ?? '-' }}</div>
                </div>

                <form wire:submit="select" novalidate>
                    <div class="mb-3">
                        <label for="examCode" class="form-label fw-semibold">Ujian tersedia</label>
                        <select id="examCode" class="form-select form-select-lg @error('examCode') is-invalid @enderror" wire:model="examCode" required>
                            <option value="">-- Pilih ujian --</option>
                            <option value="{{ $assignment->exam->code }}">
                                {{ $assignment->exam->title }} ({{ $assignment->exam->code }})
                            </option>
                        </select>
                        @error('examCode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100 auth-submit" wire:loading.attr="disabled">
                        <span wire:loading.remove>Lanjutkan</span>
                        <span wire:loading>Memeriksa ujian...</span>
                    </button>
                </form>
                <button type="button" wire:click="logout" class="btn btn-outline-secondary w-100 mt-2">Bukan Saya / Keluar</button>
            </div>
        </section>
    </div>
</main>
