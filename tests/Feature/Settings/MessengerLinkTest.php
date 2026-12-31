<?php

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('user can save valid HTTPS Messenger links on profile', function (string $input, string $expected) {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'messenger_url' => $input,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->messenger_url)->toBe($expected);
})->with([
    'm.me handle' => ['https://m.me/juan.delacruz', 'https://m.me/juan.delacruz'],
    'm.me with ref param' => ['https://m.me/juan.delacruz?ref=scola', 'https://m.me/juan.delacruz?ref=scola'],
    'm.me with surrounding whitespace' => ['  https://m.me/juan.delacruz  ', 'https://m.me/juan.delacruz'],
    'messenger.com legacy link' => ['https://messenger.com/t/juan.delacruz', 'https://messenger.com/t/juan.delacruz'],
    'www.messenger.com legacy link' => ['https://www.messenger.com/t/1000123456789', 'https://www.messenger.com/t/1000123456789'],
    'facebook.com/messages/t link' => ['https://facebook.com/messages/t/juan.delacruz', 'https://facebook.com/messages/t/juan.delacruz'],
    'www.facebook.com/messages/t link' => ['https://www.facebook.com/messages/t/1000123456789', 'https://www.facebook.com/messages/t/1000123456789'],
]);

test('user can clear messenger link with empty string or null', function (mixed $value) {
    $user = User::factory()->create([
        'messenger_url' => 'https://m.me/juan.delacruz',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'messenger_url' => $value,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->messenger_url)->toBeNull();
})->with([
    'empty string' => [''],
    'whitespace only' => ['   '],
    'null' => [null],
]);

test('omitting messenger_url on profile update preserves the existing link', function () {
    $user = User::factory()->create([
        'messenger_url' => 'https://m.me/existing.user',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Updated Name');
    expect($user->messenger_url)->toBe('https://m.me/existing.user');
});

test('invalid messenger URLs are rejected', function (string $invalidUrl) {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'messenger_url' => $invalidUrl,
        ]);

    $response
        ->assertSessionHasErrors('messenger_url')
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->messenger_url)->toBeNull();
})->with([
    'http scheme' => ['http://m.me/juan.delacruz'],
    'javascript scheme' => ['javascript:alert(1)'],
    'arbitrary domain' => ['https://evil.com/juan.delacruz'],
    'general facebook profile' => ['https://www.facebook.com/juan.delacruz'],
    'facebook messages root without thread' => ['https://www.facebook.com/messages/t/'],
    'messenger.com root without thread' => ['https://www.messenger.com/t/'],
    'messenger.com non-thread path' => ['https://www.messenger.com/privacy'],
    'bare m.me root' => ['https://m.me/'],
    'userinfo spoofing' => ['https://m.me@evil.com/juan.delacruz'],
    'exceeds 255 characters' => ['https://m.me/'.str_repeat('a', 250)],
]);

test('only active members sharing an unarchived group can view peer messenger links', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create([
        'name' => 'Alpha Leader',
        'messenger_url' => 'https://m.me/alpha.leader',
    ]);
    $peer = User::factory()->create([
        'name' => 'Beta Peer',
        'messenger_url' => 'https://www.facebook.com/messages/t/beta.peer',
    ]);
    $removedMember = User::factory()->create(['name' => 'Former Member']);
    $outsider = User::factory()->create(['name' => 'Outsider']);

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Capstone']);
    $group = Group::firstOrFail();
    $group->memberships()->create(['user_id' => $peer->id]);
    $group->memberships()->create(['user_id' => $removedMember->id]);

    $this->actingAs($peer)
        ->get(route('groups.show', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/show')
            ->has('group')
            ->has('members', 3)
            ->where('members.0.name', 'Alpha Leader')
            ->where('members.0.messenger_url', 'https://m.me/alpha.leader')
            ->where('members.1.name', 'Beta Peer')
            ->where('members.1.messenger_url', 'https://www.facebook.com/messages/t/beta.peer')
            ->where('members.2.name', 'Former Member')
            ->where('members.2.messenger_url', null)
        );

    $this->actingAs($outsider)
        ->get(route('groups.show', $group))
        ->assertNotFound();

    $group->memberships()->where('user_id', $removedMember->id)->delete();

    $this->actingAs($removedMember)
        ->get(route('groups.show', $group))
        ->assertNotFound();

    $group->update(['archived_at' => now()]);

    $this->actingAs($peer)
        ->get(route('groups.show', $group))
        ->assertNotFound();
});
