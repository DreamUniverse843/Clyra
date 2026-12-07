<?php

use App\Http\Controllers\PasswordBatchController;
use App\Http\Controllers\ReviewWebController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [ReviewWebController::class, 'loginForm'])->name('login');
Route::post('/login', [ReviewWebController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [ReviewWebController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/', [ReviewWebController::class, 'home'])->name('dashboard');

    Route::prefix('manage')->name('manage.')->middleware('review.account:admin,session')->group(function (): void {
        Route::get('/competitions', [ReviewWebController::class, 'competitions'])->name('competitions');
        Route::post('/competitions', [ReviewWebController::class, 'createCompetition'])->name('competitions.store');
        Route::get('/competitions/{competition}', [ReviewWebController::class, 'competition'])->whereNumber('competition')->name('competition');
        Route::post('/competitions/{competition}/entries', [ReviewWebController::class, 'createEntry'])->whereNumber('competition')->name('entries.store');
        Route::post('/competitions/{competition}/tasks', [ReviewWebController::class, 'generateTasks'])->whereNumber('competition')->name('tasks.generate');
        Route::post('/competitions/{competition}/task-count', [ReviewWebController::class, 'setTaskCount'])->whereNumber('competition')->name('task-count');
        Route::get('/entries/{entry}', [ReviewWebController::class, 'entry'])->whereUuid('entry')->name('entry');
        Route::post('/entries/{entry}/code', [ReviewWebController::class, 'changeCode'])->whereUuid('entry')->name('entry.code');
        Route::post('/entries/{entry}/materials', [ReviewWebController::class, 'uploadMaterial'])->whereUuid('entry')->name('entry.materials');
        Route::post('/entries/{entry}/tasks/{task}/assignments', [ReviewWebController::class, 'assign'])->whereUuid('entry')->whereNumber('task')->name('assign');
    });

    Route::prefix('review')->name('review.')->middleware('review.account:reviewer,session')->group(function (): void {
        Route::get('/', [ReviewWebController::class, 'assignments'])->name('assignments');
        Route::get('/{assignment}', [ReviewWebController::class, 'assignment'])->whereNumber('assignment')->name('assignment');
        Route::get('/{assignment}/material', [ReviewWebController::class, 'download'])->whereNumber('assignment')->name('material');
        Route::post('/{assignment}/score', [ReviewWebController::class, 'score'])->whereNumber('assignment')->name('score');
    });
});

Route::get('/setup', [SetupController::class, 'show'])->name('setup');
Route::post('/setup', [SetupController::class, 'advance'])->middleware('throttle:20,1');
Route::middleware('auth')->group(function () {
    Route::get('/workspaces', [WorkspaceController::class, 'home'])->name('workspaces');
    require __DIR__.'/workspaces.php';
    Route::middleware('review.account:admin,session')->controller(PasswordBatchController::class)->group(function () {
        Route::get('/system/accounts/template', 'template')->name('accounts.template');
        Route::post('/system/accounts/passwords', 'import')->name('accounts.passwords');
    });
    Route::middleware('review.account:admin,session')->controller(WorkspaceController::class)->group(function () {
        Route::get('/system', 'system')->name('system');
        Route::post('/system/units', 'unit');
        Route::post('/system/participations', 'participation');
        Route::post('/system/allocate', 'allocate');
        Route::post('/system/settings', 'settings');
        Route::get('/system/results', 'results')->name('system.results');
        Route::post('/system/scores/{assignment}', 'correct')->whereNumber('assignment');
    });
});
