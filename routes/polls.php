<?php

use App\Http\Controllers\Decisions\PollController;
use App\Http\Middleware\EnsureActiveGroupMember;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureActiveGroupMember::class])->group(function () {
    Route::get('/groups/{group}/polls', [PollController::class, 'index'])
        ->name('groups.polls.index');
    Route::post('/groups/{group}/polls', [PollController::class, 'store'])
        ->name('groups.polls.store');
    Route::post('/groups/{group}/polls/{poll}/vote', [PollController::class, 'vote'])
        ->scopeBindings()
        ->name('groups.polls.vote');
    Route::post('/groups/{group}/polls/{poll}/close', [PollController::class, 'close'])
        ->scopeBindings()
        ->name('groups.polls.close');
    Route::post('/groups/{group}/polls/{poll}/cancel', [PollController::class, 'cancel'])
        ->scopeBindings()
        ->name('groups.polls.cancel');
});
