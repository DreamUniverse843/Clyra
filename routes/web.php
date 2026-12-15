<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\PasswordBatchController;
use App\Http\Controllers\ReviewWebController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::get('/login', [ReviewWebController::class, 'loginForm'])->name('login');
Route::post('/login', [ReviewWebController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [ReviewWebController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', ActiveAccount::class])->group(function (): void {
    Route::get('/', [ReviewWebController::class, 'home'])->name('dashboard');
    Route::view('/profile', 'clyra.profile')->name('profile');
    Route::get('/avatars/{user}', [AvatarController::class, 'show'])->whereNumber('user')->name('avatar.show');
    Route::post('/profile/avatar', [AvatarController::class, 'update'])->name('avatar.update');
    Route::delete('/profile/avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');

    Route::prefix('manage')->name('manage.')->middleware('review.account:admin,session')->group(function (): void {
        Route::get('/competitions', [ReviewWebController::class, 'competitions'])->name('competitions');
        Route::get('/competitions/new', [ReviewWebController::class, 'competitionForm'])->name('competitions.new');
        Route::get('/competitions/{competition}/edit', [ReviewWebController::class, 'competitionForm'])->whereNumber('competition')->name('competitions.edit');
        Route::patch('/competitions/{competition}', [ReviewWebController::class, 'updateCompetition'])->whereNumber('competition')->name('competitions.update');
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
Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::get('/setup/complete', [SetupController::class, 'complete'])->name('setup.complete');
    Route::get('/workspaces', [WorkspaceController::class, 'home'])->name('workspaces');
    require __DIR__.'/workspaces.php';
    Route::middleware('review.account:admin,session')->prefix('system/users')->name('system.users')->controller(UserManagementController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/new', 'create')->name('.new');
        Route::get('/batch', 'batch')->name('.batch');
        Route::get('/{user}', 'show')->whereNumber('user')->name('.show');
        Route::patch('/{user}', 'update')->whereNumber('user')->name('.update');
        Route::post('/{user}/status', 'status')->whereNumber('user')->name('.status');
        Route::post('/{user}/reset-password', 'reset')->whereNumber('user')->name('.reset');
    });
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
