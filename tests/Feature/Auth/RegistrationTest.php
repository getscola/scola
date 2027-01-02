<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('registration screen can be rendered', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $response = $this->get('/register');

    $response->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/register')
        );
});

test('new users can register with valid password and receive verification email', function () {
    Notification::fake();

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'Password1',
        'password_confirmation' => 'Password1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('verification.notice', absolute: false));

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->password)->not->toBe('Password1')
        ->and(Hash::check('Password1', $user->password))->toBeTrue();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('registration rejects weak passwords without letters or numbers or under 8 characters', function (string $weakPassword) {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'weak@example.com',
        'password' => $weakPassword,
        'password_confirmation' => $weakPassword,
    ]);

    $response->assertSessionHasErrors('password');
    $this->assertGuest();
    expect(User::where('email', 'weak@example.com')->exists())->toBeFalse();
})->with([
    'too short' => 'Pass1',
    'letters only' => 'abcdefgh',
    'numbers only' => '12345678',
]);

test('registration rejects duplicate email', function () {
    User::factory()->create(['email' => 'duplicate@example.com']);

    $response = $this->post('/register', [
        'name' => 'Another User',
        'email' => 'duplicate@example.com',
        'password' => 'Password1',
        'password_confirmation' => 'Password1',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(User::where('email', 'duplicate@example.com')->count())->toBe(1);
});
