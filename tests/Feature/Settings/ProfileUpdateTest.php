<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('profile page is displayed', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/settings/profile');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/profile')
            ->has('mustVerifyEmail')
            ->has('hasPassword')
            ->has('status')
        );
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/settings/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/profile');

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/settings/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/profile');

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('unverified users are redirected to email verification on profile and appearance settings routes', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get('/settings')
        ->assertRedirect(route('verification.notice', absolute: false));

    $this->actingAs($user)
        ->get('/settings/profile')
        ->assertRedirect(route('verification.notice', absolute: false));

    $this->actingAs($user)
        ->patch('/settings/profile', [
            'name' => 'Updated Name',
            'email' => $user->email,
        ])
        ->assertRedirect(route('verification.notice', absolute: false));

    $this->actingAs($user)
        ->get('/settings/appearance')
        ->assertRedirect(route('verification.notice', absolute: false));
});

test('account deletion endpoint is removed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->delete('/settings/profile', [
            'password' => 'password',
        ])
        ->assertMethodNotAllowed();

    expect($user->fresh())->not->toBeNull();
});
