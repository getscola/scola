<?php

use App\Exceptions\GoogleAuthException;
use App\Models\User;
use App\Services\Auth\GoogleAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

test('links google_id to existing unverified email account when google email is verified', function () {
    $existing = User::factory()->unverified()->create([
        'email' => 'jane@school.edu',
        'google_id' => null,
    ]);

    $service = new GoogleAuthService;
    $resolved = $service->findOrCreateUser(makeSocialiteUser());

    expect($resolved->id)->toBe($existing->id)
        ->and($resolved->google_id)->toBe('google-uid-1')
        ->and($resolved->hasVerifiedEmail())->toBeTrue();
});

test('rejects unverified google email without creating or linking account', function (mixed $verifiedFlag) {
    User::factory()->create([
        'email' => 'jane@school.edu',
        'google_id' => null,
    ]);

    $service = new GoogleAuthService;
    $socialiteUser = makeSocialiteUser([
        'raw' => [
            'sub' => 'google-uid-1',
            'email' => 'jane@school.edu',
            'email_verified' => $verifiedFlag,
        ],
    ]);

    expect(fn () => $service->findOrCreateUser($socialiteUser))
        ->toThrow(GoogleAuthException::class);

    expect(User::where('email', 'jane@school.edu')->firstOrFail()->google_id)->toBeNull();
})->with([
    'false boolean' => false,
    'false string' => 'false',
    'null' => null,
]);
