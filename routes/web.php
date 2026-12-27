<?php

use App\Livewire\Exam\AttemptRunner;
use App\Livewire\Exam\ConfirmIdentity;
use App\Livewire\Exam\Login as ExamLogin;
use App\Livewire\Exam\SelectExam;
use App\Livewire\Exam\SubjectList;
use App\Livewire\Staff\Dashboard as StaffDashboard;
use App\Livewire\Staff\ExamManager;
use App\Livewire\Staff\GradingManager;
use App\Livewire\Staff\ImportManager;
use App\Livewire\Staff\IncidentManager;
use App\Livewire\Staff\Login as StaffLogin;
use App\Livewire\Staff\MasterManager;
use App\Livewire\Staff\ProctorConsole;
use App\Livewire\Staff\QuestionBank;
use App\Livewire\Staff\UserManager;
use App\Http\Controllers\QuestionImageUploadController;
use App\Http\Controllers\Staff\ItemAnalysisController;
use App\Http\Controllers\Staff\PrintGradesController;
use App\Services\ParticipantAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Participant exam portal routes (isolated from staff Fortify guard).
Route::prefix('ujian')->name('exam.')->group(function (): void {
    Route::get('/login', ExamLogin::class)->name('login');

    Route::middleware('participant.auth')->group(function (): void {
        Route::get('/pilih', SelectExam::class)->name('select');
        Route::get('/konfirmasi', ConfirmIdentity::class)->name('confirm');
        Route::post('/logout', function (ParticipantAuthService $participantAuth): RedirectResponse {
            $participantAuth->logout();

            return redirect()->route('exam.login');
        })->name('logout');
    });

    Route::middleware('participant.confirmed')->group(function (): void {
        Route::get('/beranda', SubjectList::class)->name('home');
        Route::get('/kerjakan/{attempt}', AttemptRunner::class)->name('attempt');
    });
});

// Unified staff login entry point (connected to Laravel Fortify/Auth).
Route::get('/login', StaffLogin::class)->middleware('guest')->name('login');

Route::middleware('auth')->group(function (): void {
    Route::get('dashboard', StaffDashboard::class)->name('dashboard');

    Route::prefix('staff')->name('staff.')->group(function (): void {
        Route::middleware('role:admin')->group(function (): void {
            Route::get('/master', MasterManager::class)->name('master');
            Route::get('/users', UserManager::class)->name('users');
            // Legacy endpoint retained for existing staff-import workflows; no sidebar menu entry.
            Route::get('/impor', ImportManager::class)->name('import');
            Route::get('/ujian', ExamManager::class)->name('exams');
            Route::get('/insiden', IncidentManager::class)->name('incidents');
        });

        Route::middleware('role:admin,teacher')->group(function (): void {
            Route::post('/bank-soal/gambar', QuestionImageUploadController::class)->name('questions.images.store');
            Route::get('/bank-soal', QuestionBank::class)->name('questions');
            Route::get('/penilaian', GradingManager::class)->name('grading');
            Route::get('/penilaian/analisis/{examSubject}/{schoolClass}', ItemAnalysisController::class)->name('grading.analysis');
            Route::get('/penilaian/cetak/{examSubject}/{schoolClass}', PrintGradesController::class)->name('grading.print');
        });

        Route::middleware('role:admin,proctor')->group(function (): void {
            Route::get('/pengawas', ProctorConsole::class)->name('proctor');
        });
    });
});

require __DIR__.'/settings.php';
