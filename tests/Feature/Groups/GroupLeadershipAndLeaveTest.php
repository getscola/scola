<?php

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('leadership transfer updates leader_user_id, logs role_assignments, and immediately updates permissions', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $member = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Leadership Team']);
    $group = Group::firstOrFail();
    $group->memberships()->create(['user_id' => $member->id]);

    $this->actingAs($leader)
        ->post(route('groups.transfer-leadership', $group), ['user_id' => $member->id])
        ->assertRedirect();

    expect($group->fresh()->leader_user_id)->toBe($member->id);
    $this->assertDatabaseHas('role_assignments', [
        'group_id' => $group->id,
        'user_id' => $member->id,
        'role_name' => 'Group Leader',
    ]);

    // Server-side permissions update immediately: old leader is forbidden, new leader is allowed
    $this->actingAs($leader)->get(route('groups.settings', $group))->assertForbidden();
    $this->actingAs($leader)->post(route('groups.invites.store', $group))->assertForbidden();
    $this->actingAs($member)->get(route('groups.settings', $group))->assertOk();
});

test('leadership cannot be transferred to a non-member or by a non-leader', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Guard Team']);
    $group = Group::firstOrFail();
    $group->memberships()->create(['user_id' => $member->id]);

    $this->actingAs($member)
        ->post(route('groups.transfer-leadership', $group), ['user_id' => $member->id])
        ->assertForbidden();

    $this->actingAs($leader)
        ->post(route('groups.transfer-leadership', $group), ['user_id' => $outsider->id])
        ->assertSessionHas('error');

    expect($group->fresh()->leader_user_id)->toBe($leader->id);
});
