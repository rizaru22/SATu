<a href="{{ route('dashboard') }}" class="satu-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dasbor</a>

@if ($isAdmin)
    <div class="small text-uppercase fw-bold text-secondary mt-3 mb-1 px-2">Administrator</div>
    <a href="{{ route('staff.master') }}" class="satu-nav-link {{ request()->routeIs('staff.master') ? 'active' : '' }}">Master Sekolah &amp; Data</a>
    <a href="{{ route('staff.users') }}" class="satu-nav-link {{ request()->routeIs('staff.users') ? 'active' : '' }}">Staf &amp; Hak Akses</a>
    <a href="{{ route('staff.import') }}" class="satu-nav-link {{ request()->routeIs('staff.import') ? 'active' : '' }}">Impor CSV UTF-8</a>
    <a href="{{ route('staff.exams') }}" class="satu-nav-link {{ request()->routeIs('staff.exams*') ? 'active' : '' }}">Ujian, Sesi &amp; Kartu</a>
    <a href="{{ route('staff.incidents') }}" class="satu-nav-link {{ request()->routeIs('staff.incidents') ? 'active' : '' }}">Buka Kunci &amp; Audit</a>
@endif

@if ($isAdmin || $isTeacher)
    <div class="small text-uppercase fw-bold text-secondary mt-3 mb-1 px-2">Guru Mapel</div>
    <a href="{{ route('staff.questions') }}" class="satu-nav-link {{ request()->routeIs('staff.questions') ? 'active' : '' }}">Bank Soal &amp; Duplikasi</a>
    <a href="{{ route('staff.grading') }}" class="satu-nav-link {{ request()->routeIs('staff.grading') ? 'active' : '' }}">Penilaian &amp; Publikasi</a>
@endif

@if ($isAdmin || $isProctor)
    <div class="small text-uppercase fw-bold text-secondary mt-3 mb-1 px-2">Pengawas</div>
    <a href="{{ route('staff.proctor') }}" class="satu-nav-link {{ request()->routeIs('staff.proctor') ? 'active' : '' }}">Ruang, Token &amp; Monitor</a>
@endif

<div class="small text-uppercase fw-bold text-secondary mt-3 mb-1 px-2">Akun</div>
<a href="{{ route('profile.edit') }}" class="satu-nav-link">Pengaturan Profil</a>
<a href="{{ route('security.edit') }}" class="satu-nav-link">Keamanan &amp; 2FA</a>
