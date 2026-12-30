<?php

use App\Http\Controllers\Decisions\ElectionController;
use App\Http\Middleware\EnsureActiveGroupMember;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureActiveGroupMember::class])->group(function () {
    Route::get('/groups/{group}/elections', [ElectionController::class, 'index'])
        ->name('groups.elections.index');
    Route::post('/groups/{group}/elections', [ElectionController::class, 'store'])
        ->name('groups.elections.store');
    Route::post('/groups/{group}/elections/{election}/nominate', [ElectionController::class, 'nominate'])
        ->scopeBindings()
        ->name('groups.elections.nominate');
    Route::post('/groups/{group}/elections/{election}/consent', [ElectionController::class, 'consent'])
        ->scopeBindings()
        ->name('groups.elections.consent');
    Route::post('/groups/{group}/elections/{election}/open', [ElectionController::class, 'open'])
        ->scopeBindings()
        ->name('groups.elections.open');
    Route::post('/groups/{group}/elections/{election}/vote', [ElectionController::class, 'vote'])
        ->scopeBindings()
        ->name('groups.elections.vote');
    Route::post('/groups/{group}/elections/{election}/close', [ElectionController::class, 'close'])
        ->scopeBindings()
        ->name('groups.elections.close');
    Route::post('/groups/{group}/elections/{election}/respond', [ElectionController::class, 'respond'])
        ->scopeBindings()
        ->name('groups.elections.respond');
});
