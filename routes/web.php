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
    Route::controller(OnboardingController::class)->group(function () {
        Route::get('/onboarding', 'create')->name('onboarding.create');
        Route::post('/onboarding', 'store')->name('onboarding.store');
    });
});

Route::middleware(['auth', 'onboarding'])->group(function () {
    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile', 'edit')->name('profile.edit');
        Route::patch('/profile', 'update')->name('profile.update');
        Route::delete('/profile', 'destroy')->name('profile.destroy');
    });

    Route::controller(ProjectWeekController::class)->group(function () {
        Route::get('/projectweken/{projectWeek}', 'show')->name('project-weeks.show');
        Route::post('/projectweken/{projectWeek}/voorkeuren', 'storePreferences')
            ->name('project-weeks.preferences.store');
        Route::post('/projectweken/{projectWeek}/groepen', 'storeSelfServiceGroup')
            ->name('project-weeks.groups.store');
        Route::post('/projectweken/{projectWeek}/groepen/{group}/join', 'joinSelfServiceGroup')
            ->name('project-weeks.groups.join');
        Route::delete('/projectweken/{projectWeek}/groepen/{group}', 'destroySelfServiceGroup')
            ->name('project-weeks.groups.destroy');
        Route::delete('/projectweken/{projectWeek}/groepen/{group}/leden/{member}', 'removeSelfServiceGroupMember')
            ->name('project-weeks.groups.members.destroy');
    });
});

Route::middleware(['auth', 'onboarding', 'teacher'])->prefix('docent')->name('teacher.')->group(function () {
    Route::controller(TeacherProjectWeekController::class)->group(function () {
        Route::get('/', 'overview')->name('overview');

        Route::get('/klassen', 'classesIndex')->name('classes.index');
        Route::post('/klassen', 'storeClass')->name('classes.store');
        Route::patch('/klassen/{classroom}', 'updateClass')->name('classes.update');

        Route::get('/studenten', 'studentsIndex')->name('students.index');
        Route::post('/studenten', 'storeStudent')->name('students.store');
        Route::patch('/studenten/{student}', 'updateStudent')->name('students.update');

        Route::get('/docenten', 'teachersIndex')->name('teachers.index');
        Route::post('/docenten', 'storeTeacher')->name('teachers.store');

        Route::get('/projectweken', 'index')->name('project-weeks.index');
        Route::post('/projectweken', 'storeWeek')->name('project-weeks.store');
        Route::patch('/projectweken/{projectWeek}', 'updateWeek')->name('project-weeks.update');
        Route::delete('/projectweken/{projectWeek}', 'destroyWeek')->name('project-weeks.destroy');
        Route::get('/projectweken/{projectWeek}', 'show')->name('project-weeks.show');
        Route::post('/projectweken/{projectWeek}/opdrachten', 'storeAssignment')
            ->name('project-weeks.assignments.store');
        Route::patch('/projectweken/{projectWeek}/opdrachten/{assignment}', 'updateAssignment')
            ->name('project-weeks.assignments.update');
        Route::post('/projectweken/{projectWeek}/concept/generate', 'generateDraft')
            ->name('project-weeks.draft.generate');
        Route::post('/projectweken/{projectWeek}/self-service/fill', 'fillSelfServiceGroups')
            ->name('project-weeks.self-service.fill');
        Route::post('/projectweken/{projectWeek}/concept/groepen', 'storeDraftGroup')
            ->name('project-weeks.draft-groups.store');
        Route::get('/projectweken/{projectWeek}/studenten-zoek', 'searchStudents')
            ->name('project-weeks.students.search');
        Route::post('/projectweken/{projectWeek}/concept/verplaats', 'moveDraftMember')
            ->name('project-weeks.draft-members.move');
        Route::post('/projectweken/{projectWeek}/publish', 'publish')
            ->name('project-weeks.publish');
        Route::get('/projectweken/{projectWeek}/export/pdf', 'exportPdf')
            ->name('project-weeks.export.pdf');
    });
});

require __DIR__ . '/auth.php';
