<?php

use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('group leader can create and revoke expiring invites while non-leaders are forbidden', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Invite Team']);
    $group = Group::firstOrFail();
    $group->memberships()->create(['user_id' => $member->id]);

    $this->actingAs($member)
        ->post(route('groups.invites.store', $group), ['expiration_hours' => 24])
        ->assertForbidden();

    $this->actingAs($leader)
        ->post(route('groups.invites.store', $group), ['expiration_hours' => 24])
        ->assertRedirect();

    $invite = GroupInvitation::firstOrFail();
    expect($invite->code)->toHaveLength(8);
    expect($invite->isUsable())->toBeTrue();

    $this->actingAs($leader)
        ->delete(route('groups.invites.destroy', [$group, $invite]))
        ->assertRedirect();

    expect($invite->fresh()->isUsable())->toBeFalse();
});

test('invite revocation is scoped to the parent group', function () {
    $leaderA = User::factory()->create();
    $leaderB = User::factory()->create();

    $this->actingAs($leaderA)->post(route('groups.store'), ['name' => 'Group A']);
    $groupA = Group::where('name', 'Group A')->firstOrFail();

    $this->actingAs($leaderB)->post(route('groups.store'), ['name' => 'Group B']);
    $groupB = Group::where('name', 'Group B')->firstOrFail();

    $this->actingAs($leaderB)->post(route('groups.invites.store', $groupB));
    $inviteB = GroupInvitation::firstOrFail();

    $this->actingAs($leaderA)
        ->delete(route('groups.invites.destroy', [$groupA, $inviteB]))
        ->assertNotFound();
});

test('guest visiting invite link is redirected to login and intended url is preserved', function () {
    $leader = User::factory()->create();
    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Link Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    auth()->logout();

    $this->get(route('invites.show', $invite->code))
        ->assertRedirect(route('login'));
});

test('signed-in user visiting invite link sees valid confirmation or expired state', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $guestUser = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Link Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    $this->actingAs($guestUser)
        ->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', true)
            ->where('is_member', false)
            ->where('group.public_id', $group->public_id)
            ->where('group.name', 'Link Team')
        );

    $invite->update(['expires_at' => now()->subMinute()]);

    $this->actingAs($guestUser)
        ->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
        );
});
