<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProjectWeekController;
use App\Http\Controllers\TeacherProjectWeekController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [ProjectWeekController::class, 'index'])
    ->middleware(['auth', 'onboarding', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
});

Route::middleware(['auth', 'onboarding'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/projectweken/{projectWeek}', [ProjectWeekController::class, 'show'])->name('project-weeks.show');
    Route::post('/projectweken/{projectWeek}/voorkeuren', [ProjectWeekController::class, 'storePreferences'])
        ->name('project-weeks.preferences.store');
});

Route::middleware(['auth', 'onboarding', 'teacher'])->prefix('docent')->name('teacher.')->group(function () {
    Route::get('/', [TeacherProjectWeekController::class, 'overview'])->name('overview');
    Route::get('/klassen', [TeacherProjectWeekController::class, 'classesIndex'])->name('classes.index');
    Route::post('/klassen', [TeacherProjectWeekController::class, 'storeClass'])->name('classes.store');
    Route::patch('/klassen/{classroom}', [TeacherProjectWeekController::class, 'updateClass'])->name('classes.update');
    Route::get('/projectweken', [TeacherProjectWeekController::class, 'index'])->name('project-weeks.index');
    Route::post('/projectweken', [TeacherProjectWeekController::class, 'storeWeek'])->name('project-weeks.store');
    Route::patch('/projectweken/{projectWeek}', [TeacherProjectWeekController::class, 'updateWeek'])->name('project-weeks.update');
    Route::delete('/projectweken/{projectWeek}', [TeacherProjectWeekController::class, 'destroyWeek'])->name('project-weeks.destroy');
    Route::get('/projectweken/{projectWeek}', [TeacherProjectWeekController::class, 'show'])->name('project-weeks.show');
    Route::post('/projectweken/{projectWeek}/opdrachten', [TeacherProjectWeekController::class, 'storeAssignment'])
        ->name('project-weeks.assignments.store');
    Route::patch('/projectweken/{projectWeek}/opdrachten/{assignment}', [TeacherProjectWeekController::class, 'updateAssignment'])
        ->name('project-weeks.assignments.update');
    Route::post('/projectweken/{projectWeek}/concept/generate', [TeacherProjectWeekController::class, 'generateDraft'])
        ->name('project-weeks.draft.generate');
    Route::post('/projectweken/{projectWeek}/concept/groepen', [TeacherProjectWeekController::class, 'storeDraftGroup'])
        ->name('project-weeks.draft-groups.store');
    Route::get('/projectweken/{projectWeek}/studenten-zoek', [TeacherProjectWeekController::class, 'searchStudents'])
        ->name('project-weeks.students.search');
    Route::post('/projectweken/{projectWeek}/concept/verplaats', [TeacherProjectWeekController::class, 'moveDraftMember'])
        ->name('project-weeks.draft-members.move');
    Route::post('/projectweken/{projectWeek}/publish', [TeacherProjectWeekController::class, 'publish'])
        ->name('project-weeks.publish');
    Route::get('/projectweken/{projectWeek}/export/pdf', [TeacherProjectWeekController::class, 'exportPdf'])
        ->name('project-weeks.export.pdf');
});

require __DIR__ . '/auth.php';
