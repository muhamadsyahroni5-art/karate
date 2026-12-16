<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AthleteController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BulkAssessmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DojoController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\IndicatorController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RadarProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TrainingSessionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WellnessController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'createLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.store');
    Route::get('/forgot-password', [AuthController::class, 'createForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:10,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'createResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::resource('athletes', AthleteController::class);
    Route::post('/athletes/{athlete}/guardian-consent', [AthleteController::class, 'recordGuardianConsent'])->name('athletes.consent');

    Route::middleware('role:admin|coach')->group(function (): void {
        Route::get('/assessments/bulk', [BulkAssessmentController::class, 'index'])->name('bulk-assessments.index');
        Route::post('/assessments/bulk', [BulkAssessmentController::class, 'store'])->name('bulk-assessments.store');
        Route::post('/assessments/bulk/import', [BulkAssessmentController::class, 'import'])->name('bulk-assessments.import');
        Route::get('/assessments/bulk/template', [BulkAssessmentController::class, 'template'])->name('bulk-assessments.template');
    });

    Route::get('/athletes/{athlete}/assessments/create', [AssessmentController::class, 'create'])->name('assessments.create');
    Route::post('/athletes/{athlete}/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
    Route::get('/assessments/{assessment}/edit', [AssessmentController::class, 'edit'])->name('assessments.edit');
    Route::put('/assessments/{assessment}', [AssessmentController::class, 'update'])->name('assessments.update');
    Route::post('/assessments/{assessment}/finalize', [AssessmentController::class, 'finalize'])->name('assessments.finalize');
    Route::delete('/assessments/{assessment}', [AssessmentController::class, 'destroy'])->name('assessments.destroy');

    Route::post('/athletes/{athlete}/targets', [TargetController::class, 'store'])->name('targets.store');

    Route::post('/athletes/{athlete}/events', [EventController::class, 'store'])->name('events.store');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

    Route::post('/athletes/{athlete}/notes', [NoteController::class, 'store'])->name('notes.store');
    Route::put('/notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');

    Route::post('/athletes/{athlete}/wellness', [WellnessController::class, 'store'])->name('wellness.store');
    Route::delete('/wellness/{log}', [WellnessController::class, 'destroy'])->name('wellness.destroy');

    Route::post('/athletes/{athlete}/reports', [ReportController::class, 'generate'])->name('reports.generate');
    Route::get('/reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');

    Route::resource('training-sessions', TrainingSessionController::class)
        ->except(['index'])
        ->parameters(['training-sessions' => 'session']);
    Route::get('/training-sessions', [TrainingSessionController::class, 'index'])->name('training-sessions.index');
    Route::post('/training-sessions/{session}/attendance', [TrainingSessionController::class, 'updateAttendance'])->name('training-sessions.attendance.update');
    Route::patch('/attendances/{attendance}/rpe', [AttendanceController::class, 'updateRpe'])->name('attendances.rpe.update');

    Route::middleware('role:admin|coach')->group(function (): void {
        Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
        Route::post('/alerts/check', [AlertController::class, 'check'])->name('alerts.check');
        Route::post('/alerts/read-all', [AlertController::class, 'markAllRead'])->name('alerts.read-all');
        Route::patch('/alerts/{alert}/read', [AlertController::class, 'markRead'])->name('alerts.read');
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::resource('indicators', IndicatorController::class)->except(['show']);
        Route::resource('radar-profiles', RadarProfileController::class)
            ->except(['show'])
            ->parameters(['radar-profiles' => 'radarProfile']);
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('dojos', DojoController::class)->except(['show']);
    });
});
