<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('login screen can be rendered', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $response = $this->get('/login');

    $response->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->has('canResetPassword')
            ->has('status')
        );
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('google-only user with null password cannot authenticate via password form', function () {
    $user = User::factory()->create([
        'password' => null,
        'google_id' => 'google-only-123',
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'Password1',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('logout invalidates session and blocks subsequent dashboard access', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect('/');
    $this->assertGuest();
    $this->get('/dashboard')->assertRedirect('/login');
});
