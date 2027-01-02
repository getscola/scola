<?php

use App\Http\Controllers\Tasks\DeadlineExtensionController;
use App\Http\Controllers\Tasks\ProjectController;
use App\Http\Controllers\Tasks\TaskClarificationController;
use App\Http\Controllers\Tasks\TaskController;
use App\Http\Controllers\Tasks\TaskFeedbackController;
use App\Http\Controllers\Tasks\TaskSubmissionController;
use App\Http\Middleware\EnsureActiveGroupMember;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureActiveGroupMember::class])->group(function () {
    Route::get('/groups/{group}/projects', [ProjectController::class, 'index'])
        ->name('groups.projects.index');
    Route::post('/groups/{group}/projects', [ProjectController::class, 'store'])
        ->name('groups.projects.store');
    Route::get('/groups/{group}/projects/{project}', [ProjectController::class, 'show'])
        ->scopeBindings()
        ->name('groups.projects.show');
    Route::patch('/groups/{group}/projects/{project}', [ProjectController::class, 'update'])
        ->scopeBindings()
        ->name('groups.projects.update');

    Route::get('/groups/{group}/my-tasks', [TaskController::class, 'myTasks'])
        ->name('groups.my-tasks');
    Route::get('/groups/{group}/roles/{role}/tasks', [TaskController::class, 'roleBoard'])
        ->scopeBindings()
        ->name('groups.roles.tasks');
    Route::get('/groups/{group}/tasks', [TaskController::class, 'index'])
        ->name('groups.tasks');
    Route::post('/groups/{group}/tasks', [TaskController::class, 'store'])
        ->name('groups.tasks.store');
    Route::get('/groups/{group}/tasks/{task}', [TaskController::class, 'show'])
        ->scopeBindings()
        ->name('groups.tasks.show');
    Route::patch('/groups/{group}/tasks/{task}', [TaskController::class, 'update'])
        ->scopeBindings()
        ->name('groups.tasks.update');
    Route::patch('/groups/{group}/tasks/{task}/status', [TaskController::class, 'updateStatus'])
        ->scopeBindings()
        ->name('groups.tasks.status.update');
    Route::post('/groups/{group}/tasks/{task}/feedback', [TaskFeedbackController::class, 'store'])
        ->scopeBindings()
        ->name('groups.tasks.feedback.store');

    Route::post('/groups/{group}/tasks/{task}/submissions', [TaskSubmissionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->scopeBindings()
        ->name('groups.tasks.submissions.store');
    Route::get('/groups/{group}/submissions/{submission}/download', [TaskSubmissionController::class, 'download'])
        ->name('groups.submissions.download');

    Route::post('/groups/{group}/tasks/{task}/extensions', [DeadlineExtensionController::class, 'store'])
        ->scopeBindings()
        ->name('groups.tasks.extensions.store');
    Route::post('/groups/{group}/extensions/{extension}/decide', [DeadlineExtensionController::class, 'decide'])
        ->name('groups.extensions.decide');

    Route::post('/groups/{group}/tasks/{task}/clarifications', [TaskClarificationController::class, 'store'])
        ->scopeBindings()
        ->name('groups.tasks.clarifications.store');
    Route::post('/groups/{group}/clarifications/{clarification}/answer', [TaskClarificationController::class, 'answer'])
        ->name('groups.clarifications.answer');
});
