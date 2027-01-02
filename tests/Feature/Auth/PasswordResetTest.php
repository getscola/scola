<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('reset password link screen can be rendered', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $response = $this->get('/forgot-password');

    $response->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/forgot-password')
            ->has('status')
        );
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/reset-password')
                ->has('email')
                ->has('token')
            );

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('password reset rejects weak passwords', function () {
    Notification::fake();

    $user = User::factory()->create();
    $originalHash = $user->password;

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user, $originalHash) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'lettersonly',
            'password_confirmation' => 'lettersonly',
        ]);

        $response->assertSessionHasErrors('password');
        expect($user->fresh()->password)->toBe($originalHash);

        return true;
    });
});

test('password reset rejects invalid or expired token', function () {
    $user = User::factory()->create();
    $originalHash = $user->password;

    $response = $this->post('/reset-password', [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'Password1',
        'password_confirmation' => 'Password1',
    ]);

    $response->assertSessionHasErrors('email');
    expect($user->fresh()->password)->toBe($originalHash);
});
