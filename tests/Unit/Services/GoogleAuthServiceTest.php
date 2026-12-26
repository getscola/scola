<?php

use App\Exceptions\GoogleAuthException;
use App\Models\User;
use App\Services\Auth\GoogleAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function makeSocialiteUser(array $overrides = []): SocialiteUser
{
    $user = new SocialiteUser;
    $user->id = $overrides['id'] ?? 'google-uid-1';
    $user->name = $overrides['name'] ?? 'Jane Student';
    $user->email = $overrides['email'] ?? 'jane@school.edu';
    $user->user = $overrides['raw'] ?? [
        'sub' => $user->id,
        'email' => $user->email,
        'email_verified' => true,
        'name' => $user->name,
    ];

    return $user;
}

test('creates a new verified user with null password when no account exists', function () {
    $service = new GoogleAuthService;
    $user = $service->findOrCreateUser(makeSocialiteUser(['email' => 'Jane@School.edu']));

    expect($user->exists)->toBeTrue()
        ->and($user->email)->toBe('jane@school.edu')
        ->and($user->google_id)->toBe('google-uid-1')
        ->and($user->password)->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeTrue();
});

test('returns existing user matched by google_id', function () {
    $existing = User::factory()->create([
        'google_id' => 'google-uid-1',
        'email' => 'jane@school.edu',
    ]);

    $service = new GoogleAuthService;
    $resolved = $service->findOrCreateUser(makeSocialiteUser());

    expect($resolved->id)->toBe($existing->id)
        ->and(User::count())->toBe(1);
});

test('links google_id to existing unverified email account, clears credentials and sessions, when google email is verified', function () {
    $existing = User::factory()->unverified()->create([
        'email' => 'jane@school.edu',
        'google_id' => null,
        'remember_token' => 'old-remember-token',
    ]);

    DB::table('sessions')->insert([
        'id' => 'stale-session-id',
        'user_id' => $existing->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PHPUnit',
        'payload' => 'payload',
        'last_activity' => time(),
    ]);

    $service = new GoogleAuthService;
    $resolved = $service->findOrCreateUser(makeSocialiteUser());

    expect($resolved->id)->toBe($existing->id)
        ->and($resolved->google_id)->toBe('google-uid-1')
        ->and($resolved->hasVerifiedEmail())->toBeTrue()
        ->and($resolved->password)->toBeNull()
        ->and($resolved->remember_token)->not->toBe('old-remember-token')
        ->and($resolved->remember_token)->not->toBeNull();

    expect(DB::table('sessions')->where('user_id', $existing->id)->exists())->toBeFalse();
});

test('links google_id to existing verified email account and preserves password', function () {
    $existing = User::factory()->create([
        'email' => 'jane@school.edu',
        'google_id' => null,
    ]);
    $originalPassword = $existing->password;

    $service = new GoogleAuthService;
    $resolved = $service->findOrCreateUser(makeSocialiteUser());

    expect($resolved->id)->toBe($existing->id)
        ->and($resolved->google_id)->toBe('google-uid-1')
        ->and($resolved->password)->toBe($originalPassword);
});

test('does not verify email when google_id matches but user email differs from google email', function () {
    $existing = User::factory()->unverified()->create([
        'google_id' => 'google-uid-1',
        'email' => 'different@school.edu',
    ]);

    $service = new GoogleAuthService;
    $resolved = $service->findOrCreateUser(makeSocialiteUser(['email' => 'jane@school.edu']));

    expect($resolved->id)->toBe($existing->id)
        ->and($resolved->hasVerifiedEmail())->toBeFalse();
});

test('throws when email matches an account already linked to a different google_id', function () {
    User::factory()->create([
        'email' => 'jane@school.edu',
        'google_id' => 'other-google-uid',
    ]);

    $service = new GoogleAuthService;

    expect(fn () => $service->findOrCreateUser(makeSocialiteUser(['id' => 'google-uid-1'])))
        ->toThrow(GoogleAuthException::class);
});

test('rejects unverified google email without creating or linking account', function (array $rawOverrides) {
    User::factory()->create([
        'email' => 'jane@school.edu',
        'google_id' => null,
    ]);

    $service = new GoogleAuthService;
    $socialiteUser = makeSocialiteUser([
        'raw' => array_merge([
            'sub' => 'google-uid-1',
            'email' => 'jane@school.edu',
        ], $rawOverrides),
    ]);

    expect(fn () => $service->findOrCreateUser($socialiteUser))
        ->toThrow(GoogleAuthException::class);

    expect(User::where('email', 'jane@school.edu')->firstOrFail()->google_id)->toBeNull();
})->with([
    'false boolean' => [['email_verified' => false]],
    'false string' => [['email_verified' => 'false']],
    'null' => [['email_verified' => null]],
    'missing key' => [[]],
    'true string' => [['email_verified' => 'true']],
    'integer 1' => [['email_verified' => 1]],
]);
