<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(RefreshDatabase::class);

function fakeGoogleDriver(SocialiteUser $socialiteUser): void
{
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
}

test('google redirect sends guests to google oauth', function () {
    config()->set('services.google', [
        'client_id' => 'test-client-id',
        'client_secret' => 'test-client-secret',
        'redirect' => 'http://localhost/auth/google/callback',
    ]);

    $response = $this->get(route('auth.google.redirect'));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('accounts.google.com');
});

test('google callback creates verified user and authenticates session', function () {
    $socialiteUser = new SocialiteUser;
    $socialiteUser->id = 'google-100';
    $socialiteUser->name = 'New Student';
    $socialiteUser->email = 'new@school.edu';
    $socialiteUser->user = ['email_verified' => true];

    fakeGoogleDriver($socialiteUser);

    $response = $this->get(route('auth.google.callback'));

    $user = User::where('email', 'new@school.edu')->firstOrFail();

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));

    expect($user->google_id)->toBe('google-100')
        ->and($user->hasVerifiedEmail())->toBeTrue();
});

test('google callback links existing email user and authenticates session', function () {
    $existing = User::factory()->create([
        'email' => 'existing@school.edu',
        'google_id' => null,
    ]);

    $socialiteUser = new SocialiteUser;
    $socialiteUser->id = 'google-300';
    $socialiteUser->name = 'Existing Student';
    $socialiteUser->email = 'existing@school.edu';
    $socialiteUser->user = ['email_verified' => true];

    fakeGoogleDriver($socialiteUser);

    $response = $this->get(route('auth.google.callback'));

    $this->assertAuthenticatedAs($existing);
    $response->assertRedirect(route('dashboard', absolute: false));
    expect($existing->fresh()->google_id)->toBe('google-300');
});

test('google callback redirects to login with error when user cancels', function () {
    $response = $this->get(route('auth.google.callback', ['error' => 'access_denied']));

    $this->assertGuest();
    $response->assertRedirect(route('login', absolute: false));
    $response->assertSessionHasErrors('google');
});

test('google callback redirects to login with error when google email is unverified', function () {
    $socialiteUser = new SocialiteUser;
    $socialiteUser->id = 'google-200';
    $socialiteUser->name = 'Unverified User';
    $socialiteUser->email = 'unverified@school.edu';
    $socialiteUser->user = ['email_verified' => false];

    fakeGoogleDriver($socialiteUser);

    $response = $this->get(route('auth.google.callback'));

    $this->assertGuest();
    $response->assertRedirect(route('login', absolute: false));
    $response->assertSessionHasErrors('google');
    expect(User::where('email', 'unverified@school.edu')->exists())->toBeFalse();
});

test('google callback redirects to login with error when socialite throws exception', function () {
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

    $response = $this->get(route('auth.google.callback'));

    $this->assertGuest();
    $response->assertRedirect(route('login', absolute: false));
    $response->assertSessionHasErrors('google');
});

test('google callback surfaces domain exception message when email is linked to another google account', function () {
    User::factory()->create([
        'email' => 'linked@school.edu',
        'google_id' => 'google-original',
    ]);

    $socialiteUser = new SocialiteUser;
    $socialiteUser->id = 'google-different';
    $socialiteUser->name = 'Linked Student';
    $socialiteUser->email = 'linked@school.edu';
    $socialiteUser->user = ['email_verified' => true];

    fakeGoogleDriver($socialiteUser);

    $response = $this->get(route('auth.google.callback'));

    $this->assertGuest();
    $response->assertRedirect(route('login', absolute: false));
    $response->assertSessionHasErrors([
        'google' => 'This email is already linked to a different Google account.',
    ]);
});

test('google callback redirects to login with generic error on unexpected failure', function () {
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->once()->andThrow(new RuntimeException('Unexpected OAuth failure'));
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

    $response = $this->get(route('auth.google.callback'));

    $this->assertGuest();
    $response->assertRedirect(route('login', absolute: false));
    $response->assertSessionHasErrors([
        'google' => 'Unable to complete Google sign-in. Please try again.',
    ]);
});
