<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#053866">
    <title>{{ $title ?? 'Panel Staf' }} - {{ config('app.name', 'SATu') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/colors.css') }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    @livewireStyles
</head>
<body>
    @php
        $user = auth()->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $isTeacher = $user?->isTeacher() ?? false;
        $isProctor = $user?->isProctor() ?? false;
    @endphp
    <div class="satu-shell">
        <nav class="navbar navbar-expand-lg border-bottom border-light-subtle sticky-top no-print">
            <div class="container-fluid px-3 px-lg-4">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-primary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#staffMenu" aria-controls="staffMenu">
                        Menu
                    </button>
                    <a class="navbar-brand d-flex align-items-center gap-2 m-0" href="{{ route('dashboard') }}">
                        <span class="brand-mark fs-4">S<span class="accent">A</span>Tu</span>
                        <span class="small fw-semibold text-secondary d-none d-sm-inline">Panel Staf</span>
                    </a>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-secondary d-none d-md-inline">
                        {{ $user?->name }}
                        @if ($user && $user->roles->isNotEmpty())
                            <span class="badge bg-info-subtle text-primary ms-1">{{ $user->roles->pluck('label')->implode(', ') }}</span>
                        @endif
                    </span>
                    <a href="{{ route('profile.edit') }}" class="btn btn-outline-secondary btn-sm">Profil</a>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">Keluar</button>
                    </form>
                </div>
            </div>
        </nav>

        <div class="d-flex flex-grow-1">
            <aside class="satu-sidebar d-none d-lg-flex flex-column p-3 gap-1 no-print">
                @include('partials.staff-nav', ['isAdmin' => $isAdmin, 'isTeacher' => $isTeacher, 'isProctor' => $isProctor])
            </aside>

            <div class="offcanvas offcanvas-start no-print" tabindex="-1" id="staffMenu" aria-labelledby="staffMenuLabel">
                <div class="offcanvas-header border-bottom">
                    <h5 class="offcanvas-title fw-bold" id="staffMenuLabel">Menu SATu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
                </div>
                <div class="offcanvas-body d-flex flex-column gap-1">
                    @include('partials.staff-nav', ['isAdmin' => $isAdmin, 'isTeacher' => $isTeacher, 'isProctor' => $isProctor])
                </div>
            </div>

            <main class="flex-grow-1 p-3 p-lg-4">
                <div class="container-fluid px-0">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    @livewireScripts
</body>
</html>
