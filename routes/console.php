<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ops:prune-sessions', function () {
    $connection = config('session.connection');
    $table = (string) config('session.table', 'sessions');
    $lifetime = (int) config('session.lifetime', 120);
    $cutoff = now()->subMinutes($lifetime)->getTimestamp();

    $deleted = DB::connection($connection)
        ->table($table)
        ->where('last_activity', '<', $cutoff)
        ->delete();

    $this->info("Pruned {$deleted} expired session record(s).");
})->purpose('Prune expired database sessions');

Artisan::command('ops:prune-cache', function () {
    $now = now()->getTimestamp();

    $cacheConnection = config('cache.stores.database.connection');
    $cacheTable = (string) config('cache.stores.database.table', 'cache');

    $deletedCache = DB::connection($cacheConnection)
        ->table($cacheTable)
        ->where('expiration', '<', $now)
        ->delete();

    $lockConnection = config('cache.stores.database.lock_connection') ?: $cacheConnection;
    $lockTable = (string) (config('cache.stores.database.lock_table') ?: 'cache_locks');
    $deletedLocks = 0;

    if (Schema::connection($lockConnection)->hasTable($lockTable)) {
        $deletedLocks = DB::connection($lockConnection)
            ->table($lockTable)
            ->where('expiration', '<', $now)
            ->delete();
    }

    $this->info("Pruned {$deletedCache} expired cache entry(ies) and {$deletedLocks} expired lock(s).");
})->purpose('Prune expired database cache and lock entries');

Artisan::command('ops:prune-notifications {--days=90 : Delete read notifications older than this many days}', function () {
    $days = max(1, (int) $this->option('days'));
    $cutoff = now()->subDays($days);

    $deleted = DB::table('notifications')
        ->whereNotNull('read_at')
        ->where('read_at', '<', $cutoff)
        ->delete();

    $this->info("Pruned {$deleted} read notification(s) older than {$days} days.");
})->purpose('Prune old read database notifications');

Schedule::command('ops:prune-sessions')->hourly();
Schedule::command('ops:prune-cache')->hourly();
Schedule::command('ops:prune-notifications')->daily();
