<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    Route::get('notifications', function () {
        return Inertia::render('notifications/index');
    })->name('notifications.index');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/groups.php';
require __DIR__.'/tasks.php';
require __DIR__.'/access.php';
require __DIR__.'/polls.php';
require __DIR__.'/elections.php';
