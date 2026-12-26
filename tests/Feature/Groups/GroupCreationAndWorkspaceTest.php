<?php

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('verified user can create a group and starts as group leader and member', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('groups.store'), [
        'name' => 'Capstone Group 1',
    ]);

    $group = Group::firstOrFail();

    $response->assertRedirect(route('groups.show', $group));
    expect($group->name)->toBe('Capstone Group 1');
    expect($group->creator_user_id)->toBe($user->id);
    expect($group->leader_user_id)->toBe($user->id);
    expect($group->hasMember($user))->toBeTrue();
    $this->assertDatabaseHas('role_assignments', [
        'group_id' => $group->id,
        'user_id' => $user->id,
        'role_name' => 'Group Leader',
    ]);
});

test('group workspace renders for active members and shares active groups in inertia props', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $user = User::factory()->create();
    $this->actingAs($user)->post(route('groups.store'), ['name' => 'Alpha']);
    $group = Group::firstOrFail();

    $this->actingAs($user)
        ->get(route('groups.show', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/show')
            ->has('groups', 1)
            ->where('groups.0.public_id', $group->public_id)
            ->where('groups.0.is_leader', true)
            ->where('group.public_id', $group->public_id)
            ->where('group.name', 'Alpha')
            ->has('members', 1)
        );
});

test('non-members and archived groups receive 404 on group workspace and settings', function () {
    $leader = User::factory()->create();
    $outsider = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Secret Group']);
    $group = Group::firstOrFail();

    $this->actingAs($outsider)->get(route('groups.show', $group))->assertNotFound();
    $this->actingAs($outsider)->get(route('groups.settings', $group))->assertNotFound();

    $group->update(['archived_at' => now()]);

    $this->actingAs($leader)->get(route('groups.show', $group))->assertNotFound();
    $this->actingAs($leader)->get(route('groups.settings', $group))->assertNotFound();
});

test('only group leader can view group settings', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $member = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Team']);
    $group = Group::firstOrFail();
    $group->memberships()->create(['user_id' => $member->id]);

    $this->actingAs($leader)->get(route('groups.settings', $group))->assertOk();
    $this->actingAs($member)->get(route('groups.settings', $group))->assertForbidden();
});
