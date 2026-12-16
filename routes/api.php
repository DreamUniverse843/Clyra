<?php

use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware('review.account:admin')->group(function (): void {
    Route::post('competitions', [ReviewController::class, 'createCompetition']);
    Route::patch('competitions/{competition}', [ReviewController::class, 'updateCompetition'])->whereNumber('competition');
    Route::patch('competitions/{competition}/task-count', [ReviewController::class, 'setTaskCount'])->whereNumber('competition');
    Route::post('competitions/{competition}/entries', [ReviewController::class, 'createEntry'])->whereNumber('competition');
    Route::post('competitions/{competition}/tasks', [ReviewController::class, 'generateTasks'])->whereNumber('competition');
    Route::match(['post', 'delete'], 'entries/{entry}/publication', [SubmissionController::class, 'publish'])->whereUuid('entry');
    Route::patch('entries/{entry}/code', [ReviewController::class, 'changeCode'])->whereUuid('entry');
    Route::post('entries/{entry}/materials', [ReviewController::class, 'uploadMaterial'])->whereUuid('entry');
    Route::get('entries/{entry}/review-status', [ReviewController::class, 'status'])->whereUuid('entry');
    Route::post('tasks/{task}/assignments', [ReviewController::class, 'assign'])->whereNumber('task');
});

Route::middleware('review.account:reviewer')->group(function (): void {
    Route::get('assignments', [ReviewController::class, 'assignments']);
    Route::get('assignments/{assignment}/material', [ReviewController::class, 'download'])->whereNumber('assignment');
    Route::put('assignments/{assignment}/score', [ReviewController::class, 'score'])->whereNumber('assignment');
});

Route::middleware('review.account:authenticated')->name('api.')->group(__DIR__.'/workspaces.php');
