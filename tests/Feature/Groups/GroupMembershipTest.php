<?php

use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('multiple users can join a group with no upper cap', function () {
    $leader = User::factory()->create();
    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Open Group']);
    $group = Group::firstOrFail();

    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    $joiners = User::factory()->count(4)->create();
    foreach ($joiners as $joiner) {
        $this->actingAs($joiner)
            ->post(route('groups.join'), ['code' => strtolower($invite->code)])
            ->assertRedirect(route('groups.show', $group))
            ->assertSessionHas('success');
    }

    expect($group->memberships()->count())->toBe(5);
});

test('duplicate joins are blocked with a flash error', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'No Dupes']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    $this->actingAs($member)->post(route('groups.join'), ['code' => $invite->code]);

    $this->actingAs($member)
        ->from(route('groups.index'))
        ->post(route('groups.join'), ['code' => $invite->code])
        ->assertRedirect(route('groups.index'))
        ->assertSessionHas('error');

    expect($group->memberships()->count())->toBe(2);
});

test('joining with an unknown or invalid invite code is blocked', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('groups.index'))
        ->post(route('groups.join'), ['code' => 'UNKNOWN1'])
        ->assertRedirect(route('groups.index'))
        ->assertSessionHas('error');

    expect($user->groups()->count())->toBe(0);
});

test('joining with an expired invite is blocked', function () {
    $leader = User::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Expired Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    $invite->update(['expires_at' => now()->subMinute()]);

    $this->actingAs($user)
        ->from(route('groups.index'))
        ->post(route('groups.join'), ['code' => $invite->code])
        ->assertRedirect(route('groups.index'))
        ->assertSessionHas('error');

    expect($group->memberships()->count())->toBe(1);
});

test('joining with a revoked invite is blocked', function () {
    $leader = User::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Revoked Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    $invite->update(['revoked_at' => now()]);

    $this->actingAs($user)
        ->from(route('groups.index'))
        ->post(route('groups.join'), ['code' => $invite->code])
        ->assertRedirect(route('groups.index'))
        ->assertSessionHas('error');

    expect($group->memberships()->count())->toBe(1);
});

test('joining an archived group is blocked', function () {
    $leader = User::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Archived Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    $group->update(['archived_at' => now()]);

    $this->actingAs($user)
        ->from(route('groups.index'))
        ->post(route('groups.join'), ['code' => $invite->code])
        ->assertRedirect(route('groups.index'))
        ->assertSessionHas('error');

    expect($group->memberships()->count())->toBe(1);
});
