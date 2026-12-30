<?php

use App\Http\Controllers\Access\AccessRequestController;
use App\Http\Middleware\EnsureActiveGroupMember;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureActiveGroupMember::class])->group(function () {
    Route::get('/groups/{group}/access-requests', [AccessRequestController::class, 'index'])
        ->name('groups.access-requests.index');
    Route::post('/groups/{group}/tasks/{task}/access-requests', [AccessRequestController::class, 'storeForTask'])
        ->middleware('throttle:10,1')
        ->scopeBindings()
        ->name('groups.tasks.access-requests.store');
    Route::post('/groups/{group}/roles/{role}/access-requests', [AccessRequestController::class, 'storeForRole'])
        ->middleware('throttle:10,1')
        ->scopeBindings()
        ->name('groups.roles.access-requests.store');
    Route::post('/groups/{group}/access-requests/{accessRequest}/decide', [AccessRequestController::class, 'decide'])
        ->scopeBindings()
        ->name('groups.access-requests.decide');
    Route::post('/groups/{group}/access-requests/{accessRequest}/revoke', [AccessRequestController::class, 'revoke'])
        ->scopeBindings()
        ->name('groups.access-requests.revoke');
});
