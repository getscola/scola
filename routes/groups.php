<?php

use App\Http\Controllers\Groups\GroupController;
use App\Http\Controllers\Groups\GroupInviteController;
use App\Http\Controllers\Groups\GroupLeadershipController;
use App\Http\Controllers\Groups\GroupMembershipController;
use App\Http\Controllers\Groups\GroupRoleController;
use App\Http\Middleware\EnsureActiveGroupMember;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/groups', [GroupController::class, 'index'])->name('groups.index');
    Route::post('/groups', [GroupController::class, 'store'])->name('groups.store');
    Route::post('/groups/join', [GroupMembershipController::class, 'joinByCode'])
        ->middleware('throttle:10,1')
        ->name('groups.join');
    Route::get('/invites/{code}', [GroupInviteController::class, 'show'])
        ->middleware('throttle:20,1')
        ->name('invites.show');

    Route::middleware(EnsureActiveGroupMember::class)->group(function () {
        Route::get('/groups/{group}', [GroupController::class, 'show'])->name('groups.show');
        Route::get('/groups/{group}/settings', [GroupController::class, 'settings'])->name('groups.settings');
        Route::post('/groups/{group}/invites', [GroupInviteController::class, 'store'])->name('groups.invites.store');
        Route::delete('/groups/{group}/invites/{invitation}', [GroupInviteController::class, 'destroy'])
            ->scopeBindings()
            ->name('groups.invites.destroy');
        Route::post('/groups/{group}/transfer-leadership', [GroupLeadershipController::class, 'store'])
            ->name('groups.transfer-leadership');
        Route::post('/groups/{group}/leave', [GroupMembershipController::class, 'leave'])
            ->name('groups.leave');
        Route::delete('/groups/{group}/members/{member}', [GroupMembershipController::class, 'destroy'])
            ->scopeBindings()
            ->name('groups.members.destroy');
        Route::post('/groups/{group}/roles', [GroupRoleController::class, 'store'])
            ->name('groups.roles.store');
        Route::patch('/groups/{group}/roles/{role}', [GroupRoleController::class, 'update'])
            ->scopeBindings()
            ->name('groups.roles.update');
        Route::delete('/groups/{group}/roles/{role}', [GroupRoleController::class, 'destroy'])
            ->scopeBindings()
            ->name('groups.roles.destroy');
        Route::put('/groups/{group}/roles/{role}/members', [GroupRoleController::class, 'syncMembers'])
            ->scopeBindings()
            ->name('groups.roles.members.sync');
    });
});
