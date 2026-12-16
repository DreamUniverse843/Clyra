<?php

use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\WorkspaceController as Workspace;
use Illuminate\Support\Facades\Route;

Route::controller(SubmissionController::class)->group(function (): void {
    Route::get('submissions', 'index')->name('submissions');
    Route::post('submissions/{entry?}', 'submit')->whereUuid('entry')->name('submissions.submit');
    Route::get('units/{scope}/entries/{entry}/materials/{material}', 'download')->whereNumber(['scope', 'material'])->whereUuid('entry')->name('submissions.material');
    Route::post('units/{scope}/entries/{entry}/materials/{material}/check', 'check')->whereNumber(['scope', 'material'])->whereUuid('entry')->name('submissions.check');
});

Route::get('units/{scope}', [Workspace::class, 'scope'])->whereNumber('scope')->name('workspace.unit');
Route::post('units/{scope}/entries', [Workspace::class, 'submit'])->whereNumber('scope');
Route::post('units/{scope}/entries/{entry}/materials', [Workspace::class, 'material'])->whereUuid('entry');
Route::post('units/{scope}/tasks/{task}/assign', [Workspace::class, 'assign'])->whereNumber('task');
Route::post('grants', [Workspace::class, 'grant']);
Route::post('grants/{grant}/revoke', [Workspace::class, 'revoke'])->whereNumber('grant');
