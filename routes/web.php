<?php

use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\Admin\LmsAcademicSessionController;
use App\Http\Controllers\Admin\LmsDashboardController;
use App\Http\Controllers\Admin\LmsSubjectLessonController;
use App\Http\Controllers\Admin\LmsTermController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LessonFileController;
use App\Http\Controllers\SubjectLessonController;
use App\Http\Controllers\TermClassSubjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'sub_user'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)
        ->name('dashboard');

    Route::get('/sessions/{academicSession}', [AcademicSessionController::class, 'show'])
        ->name('sessions.show');

    Route::get('/sessions/{academicSession}/terms/{term}', [TermClassSubjectController::class, 'show'])
        ->name('terms.show');

    Route::get('/sessions/{academicSession}/terms/{term}/classes/{schoolClass}/subjects/{subject}', [SubjectLessonController::class, 'show'])
        ->name('subjects.lessons');
});

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/admin/lms', LmsDashboardController::class)
        ->name('admin.lms');

    Route::prefix('admin/lms')->name('admin.lms.')->group(function (): void {
        Route::get('/sessions/{academicSession}', [LmsAcademicSessionController::class, 'show'])
            ->name('sessions.show');

        Route::get('/sessions/{academicSession}/terms/{term}', [LmsTermController::class, 'show'])
            ->name('terms.show');

        Route::get('/sessions/{academicSession}/terms/{term}/classes/{schoolClass}/subjects/{subject}', [LmsSubjectLessonController::class, 'show'])
            ->name('subjects.lessons');
    });
});
Route::middleware('auth')->group(function (): void {
    Route::get('/lessons/{lesson}/view', [LessonFileController::class, 'view'])
        ->name('lessons.view');

    Route::get('/lessons/{lesson}/download', [LessonFileController::class, 'download'])
        ->name('lessons.download');
});
