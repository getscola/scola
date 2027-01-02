<?php

use App\Actions\Groups\RevokeGroupInviteAction;
use App\Exceptions\Groups\GroupActionException;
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

    // Authorization runs before validation for non-leaders
    $this->actingAs($member)
        ->post(route('groups.invites.store', $group), ['expiration_hours' => 0])
        ->assertForbidden();

    $this->actingAs($leader)
        ->post(route('groups.invites.store', $group), ['expiration_hours' => 24])
        ->assertRedirect();

    $invite = GroupInvitation::firstOrFail();
    expect($invite->code)->toHaveLength(8);
    expect($invite->isUsable())->toBeTrue();

    // Non-leader active member cannot revoke own group's invite
    $this->actingAs($member)
        ->delete(route('groups.invites.destroy', [$group, $invite]))
        ->assertForbidden();

    $this->actingAs($leader)
        ->delete(route('groups.invites.destroy', [$group, $invite]))
        ->assertRedirect();

    expect($invite->fresh()->isUsable())->toBeFalse();
});

test('invite revocation is scoped to the parent group for leaders and active non-leader members', function () {
    $leaderA = User::factory()->create();
    $memberA = User::factory()->create();
    $leaderB = User::factory()->create();

    $this->actingAs($leaderA)->post(route('groups.store'), ['name' => 'Group A']);
    $groupA = Group::where('name', 'Group A')->firstOrFail();
    $groupA->memberships()->create(['user_id' => $memberA->id]);

    $this->actingAs($leaderB)->post(route('groups.store'), ['name' => 'Group B']);
    $groupB = Group::where('name', 'Group B')->firstOrFail();

    $this->actingAs($leaderB)->post(route('groups.invites.store', $groupB));
    $inviteB = GroupInvitation::firstOrFail();

    $this->actingAs($leaderA)
        ->delete(route('groups.invites.destroy', [$groupA, $inviteB]))
        ->assertNotFound();

    $this->actingAs($memberA)
        ->delete(route('groups.invites.destroy', [$groupA, $inviteB]))
        ->assertNotFound();

    expect(fn () => app(RevokeGroupInviteAction::class)->execute($groupA, $inviteB))
        ->toThrow(GroupActionException::class);
});

test('invite creation uses 72h default, validates bounds, and returns 404 for archived groups', function () {
    $this->travelTo(now()->startOfSecond());

    $leader = User::factory()->create();
    $outsider = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Validation Team']);
    $group = Group::firstOrFail();

    // Default expiration_hours is 72
    $this->actingAs($leader)
        ->post(route('groups.invites.store', $group))
        ->assertRedirect();

    $invite = GroupInvitation::firstOrFail();
    expect($invite->expires_at->equalTo(now()->addHours(72)))->toBeTrue();

    // Validation boundaries (min:1, max:720)
    $this->actingAs($leader)
        ->post(route('groups.invites.store', $group), ['expiration_hours' => 0])
        ->assertSessionHasErrors('expiration_hours');

    $this->actingAs($leader)
        ->post(route('groups.invites.store', $group), ['expiration_hours' => 721])
        ->assertSessionHasErrors('expiration_hours');

    // Outsider gets 404 even with invalid payload (authorization before validation)
    $this->actingAs($outsider)
        ->post(route('groups.invites.store', $group), ['expiration_hours' => 0])
        ->assertNotFound();

    // Archived group returns 404 even with invalid payload
    $group->update(['archived_at' => now()]);

    $this->actingAs($leader)
        ->post(route('groups.invites.store', $group), ['expiration_hours' => 0])
        ->assertNotFound();
});

test('guest visiting valid invite link sees preview and stores intended url in session', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Link Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    auth()->logout();

    $this->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertSessionHas('url.intended', route('invites.show', $invite->code))
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('code', $invite->code)
            ->where('is_valid', true)
            ->where('error', null)
            ->where('is_authenticated', false)
            ->where('is_member', false)
            ->where('group.public_id', $group->public_id)
            ->where('group.name', 'Link Team')
        );
});

test('guest visiting invalid, expired, revoked, or archived invite sees generic error without group details', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Hidden Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    auth()->logout();

    // Unknown code
    $this->get(route('invites.show', 'NOTFOUND'))
        ->assertOk()
        ->assertSessionMissing('url.intended')
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
            ->where('is_authenticated', false)
            ->where('is_member', false)
            ->where('group', null)
        );

    // Expired invite
    $invite->update(['expires_at' => now()->subMinute()]);
    $this->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertSessionMissing('url.intended')
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
            ->where('is_authenticated', false)
            ->where('is_member', false)
            ->where('group', null)
        );

    // Revoked invite
    $invite->update(['expires_at' => now()->addHour(), 'revoked_at' => now()]);
    $this->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertSessionMissing('url.intended')
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
            ->where('is_authenticated', false)
            ->where('is_member', false)
            ->where('group', null)
        );

    // Archived group
    $invite->update(['revoked_at' => null]);
    $group->update(['archived_at' => now()]);
    $this->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertSessionMissing('url.intended')
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
            ->where('is_authenticated', false)
            ->where('is_member', false)
            ->where('group', null)
        );
});

test('unverified user visiting invite link sees invite preview as authenticated', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $unverified = User::factory()->unverified()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Verify Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    $this->actingAs($unverified)
        ->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('code', $invite->code)
            ->where('is_valid', true)
            ->where('is_authenticated', true)
            ->where('is_member', false)
            ->where('group.public_id', $group->public_id)
            ->where('group.name', 'Verify Team')
        );
});

test('signed-in verified user visiting invite link sees valid, member, expired, revoked, archived, and invalid states', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $guestUser = User::factory()->create();
    $existingMember = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Link Team']);
    $group = Group::firstOrFail();
    $group->memberships()->create(['user_id' => $existingMember->id]);

    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    // Valid invite for non-member
    $this->actingAs($guestUser)
        ->get(route('invites.show', strtolower($invite->code)))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('code', $invite->code)
            ->where('is_valid', true)
            ->where('is_authenticated', true)
            ->where('is_member', false)
            ->where('group.public_id', $group->public_id)
            ->where('group.name', 'Link Team')
        );

    // Valid invite for existing member
    $this->actingAs($existingMember)
        ->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', true)
            ->where('is_authenticated', true)
            ->where('is_member', true)
            ->where('group.public_id', $group->public_id)
        );

    // Unknown code
    $this->actingAs($guestUser)
        ->get(route('invites.show', 'NOTFOUND'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
            ->where('is_authenticated', true)
            ->where('is_member', false)
            ->where('group', null)
        );

    // Expired invite (is_member gated to false when invalid)
    $invite->update(['expires_at' => now()->subMinute()]);

    $this->actingAs($existingMember)
        ->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
            ->where('is_authenticated', true)
            ->where('is_member', false)
            ->where('group', null)
        );

    // Revoked invite
    $invite->update(['expires_at' => now()->addHour(), 'revoked_at' => now()]);

    $this->actingAs($existingMember)
        ->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
            ->where('is_authenticated', true)
            ->where('is_member', false)
            ->where('group', null)
        );

    // Archived group
    $invite->update(['revoked_at' => null]);
    $group->update(['archived_at' => now()]);

    $this->actingAs($existingMember)
        ->get(route('invites.show', $invite->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('invites/show')
            ->where('is_valid', false)
            ->where('is_authenticated', true)
            ->where('is_member', false)
            ->where('group', null)
        );
});
