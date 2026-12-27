<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/settings/password')
        ->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/password');

    expect(Hash::check('NewPassword1', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/settings/password')
        ->put('/settings/password', [
            'current_password' => 'wrong-password',
            'password' => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect('/settings/password');
});

test('google-only user with null password can set an initial password without current_password', function () {
    $user = User::factory()->create([
        'password' => null,
        'google_id' => 'google-uid-123',
    ]);

    $response = $this
        ->actingAs($user)
        ->from('/settings/password')
        ->put('/settings/password', [
            'password' => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/password');

    expect(Hash::check('NewPassword1', $user->refresh()->password))->toBeTrue();
});

test('google-only user setting initial password must still satisfy password policy', function () {
    $user = User::factory()->create([
        'password' => null,
        'google_id' => 'google-uid-123',
    ]);

    $response = $this
        ->actingAs($user)
        ->from('/settings/password')
        ->put('/settings/password', [
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect('/settings/password');

    expect($user->refresh()->password)->toBeNull();
});

test('unverified users are redirected to email verification on password settings routes', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get('/settings/password')
        ->assertRedirect(route('verification.notice', absolute: false));

    $this->actingAs($user)
        ->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ])
        ->assertRedirect(route('verification.notice', absolute: false));
});
