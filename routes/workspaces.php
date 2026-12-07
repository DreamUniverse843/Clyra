<?php

use App\Http\Controllers\WorkspaceController as Workspace;
use Illuminate\Support\Facades\Route;

Route::get('units/{scope}', [Workspace::class, 'scope'])->whereNumber('scope')->name('workspace.unit');
Route::post('units/{scope}/entries', [Workspace::class, 'submit'])->whereNumber('scope');
Route::post('units/{scope}/entries/{entry}/materials', [Workspace::class, 'material'])->whereUuid('entry');
Route::post('units/{scope}/tasks/{task}/assign', [Workspace::class, 'assign'])->whereNumber('task');
Route::post('grants', [Workspace::class, 'grant']);
Route::post('grants/{grant}/revoke', [Workspace::class, 'revoke'])->whereNumber('grant');
