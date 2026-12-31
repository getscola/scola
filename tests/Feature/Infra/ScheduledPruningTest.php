<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('registers the scheduled pruning commands in schedule:list', function () {
    $exitCode = Artisan::call('schedule:list');
    $output = Artisan::output();

    expect($exitCode)->toBe(0);
    expect($output)->toContain('ops:prune-sessions');
    expect($output)->toContain('ops:prune-cache');
    expect($output)->toContain('ops:prune-notifications');
});

it('prunes only expired database sessions', function () {
    config()->set('session.lifetime', 120);

    $now = now()->getTimestamp();

    DB::table('sessions')->insert([
        [
            'id' => 'expired-session',
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode('expired'),
            'last_activity' => $now - (121 * 60),
        ],
        [
            'id' => 'active-session',
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode('active'),
            'last_activity' => $now - (30 * 60),
        ],
    ]);

    $this->artisan('ops:prune-sessions')->assertSuccessful();

    expect(DB::table('sessions')->where('id', 'expired-session')->exists())->toBeFalse();
    expect(DB::table('sessions')->where('id', 'active-session')->exists())->toBeTrue();
});

it('prunes only expired database cache entries and locks', function () {
    $now = now()->getTimestamp();

    DB::table('cache')->insert([
        [
            'key' => 'expired-key',
            'value' => 'old',
            'expiration' => $now - 60,
        ],
        [
            'key' => 'active-key',
            'value' => 'fresh',
            'expiration' => $now + 300,
        ],
    ]);

    DB::table('cache_locks')->insert([
        [
            'key' => 'expired-lock',
            'owner' => 'worker-1',
            'expiration' => $now - 60,
        ],
        [
            'key' => 'active-lock',
            'owner' => 'worker-2',
            'expiration' => $now + 300,
        ],
    ]);

    $this->artisan('ops:prune-cache')->assertSuccessful();

    expect(DB::table('cache')->where('key', 'expired-key')->exists())->toBeFalse();
    expect(DB::table('cache')->where('key', 'active-key')->exists())->toBeTrue();
    expect(DB::table('cache_locks')->where('key', 'expired-lock')->exists())->toBeFalse();
    expect(DB::table('cache_locks')->where('key', 'active-lock')->exists())->toBeTrue();
});

it('prunes only old read notifications while preserving unread and recent read ones', function () {
    $oldReadId = (string) Str::uuid();
    $recentReadId = (string) Str::uuid();
    $unreadOldId = (string) Str::uuid();

    DB::table('notifications')->insert([
        [
            'id' => $oldReadId,
            'type' => 'App\\Notifications\\TaskAssignedNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => 1,
            'data' => json_encode(['title' => 'Old read']),
            'read_at' => now()->subDays(91),
            'created_at' => now()->subDays(95),
            'updated_at' => now()->subDays(91),
        ],
        [
            'id' => $recentReadId,
            'type' => 'App\\Notifications\\TaskAssignedNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => 1,
            'data' => json_encode(['title' => 'Recent read']),
            'read_at' => now()->subDays(30),
            'created_at' => now()->subDays(35),
            'updated_at' => now()->subDays(30),
        ],
        [
            'id' => $unreadOldId,
            'type' => 'App\\Notifications\\TaskAssignedNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => 1,
            'data' => json_encode(['title' => 'Unread old']),
            'read_at' => null,
            'created_at' => now()->subDays(120),
            'updated_at' => now()->subDays(120),
        ],
    ]);

    $this->artisan('ops:prune-notifications')->assertSuccessful();

    expect(DB::table('notifications')->where('id', $oldReadId)->exists())->toBeFalse();
    expect(DB::table('notifications')->where('id', $recentReadId)->exists())->toBeTrue();
    expect(DB::table('notifications')->where('id', $unreadOldId)->exists())->toBeTrue();
});
