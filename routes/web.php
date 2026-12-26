<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::get('invites/{code}', function (string $code) {
    return Inertia::render('invites/show', [
        'code' => $code,
    ]);
})->name('invites.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    Route::get('groups', function () {
        return Inertia::render('groups/index');
    })->name('groups.index');

    Route::get('groups/{group}', function (string $group) {
        return Inertia::render('groups/workspace', [
            'groupId' => $group,
        ]);
    })->name('groups.show');

    Route::get('groups/{group}/tasks', function (string $group) {
        return Inertia::render('groups/workspace', [
            'groupId' => $group,
        ]);
    })->name('groups.tasks');

    Route::get('groups/{group}/settings', function (string $group) {
        return Inertia::render('groups/settings', [
            'groupId' => $group,
        ]);
    })->name('groups.settings');

    Route::get('notifications', function () {
        return Inertia::render('notifications/index');
    })->name('notifications.index');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/groups.php';
