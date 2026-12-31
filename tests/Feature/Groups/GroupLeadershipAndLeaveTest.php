<?php

use App\Events\Groups\GroupMemberRemoved;
use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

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
    $this->actingAs($member)->get(route('groups.settings', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/settings')
            ->has('group')
            ->has('members')
            ->has('invites')
            ->has('roles')
        );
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

    $this->actingAs($leader)
        ->post(route('groups.transfer-leadership', $group), ['user_id' => 999999])
        ->assertSessionHas('error');

    expect($group->fresh()->leader_user_id)->toBe($leader->id);
});

test('leader cannot leave while other members remain, but can leave after transferring leadership', function () {
    Event::fake([GroupMemberRemoved::class]);

    $leader = User::factory()->create();
    $member = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Leave Team']);
    $group = Group::firstOrFail();
    $group->memberships()->create(['user_id' => $member->id]);

    $this->actingAs($leader)
        ->post(route('groups.leave', $group))
        ->assertSessionHas('error');

    expect($group->hasMember($leader))->toBeTrue();
    Event::assertNotDispatched(GroupMemberRemoved::class);

    $this->actingAs($leader)
        ->post(route('groups.transfer-leadership', $group), ['user_id' => $member->id]);

    $this->actingAs($leader)
        ->post(route('groups.leave', $group))
        ->assertRedirect(route('groups.index'));

    expect($group->fresh()->hasMember($leader))->toBeFalse();
    expect($group->fresh()->isArchived())->toBeFalse();

    Event::assertDispatched(GroupMemberRemoved::class, fn (GroupMemberRemoved $e) => $e->group->id === $group->id
        && $e->user->id === $leader->id
        && $e->reason === 'left');
});

test('leaving as the last member archives the group and invalidates all active invites', function () {
    Event::fake([GroupMemberRemoved::class]);

    $leader = User::factory()->create();
    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Solo Team']);
    $group = Group::firstOrFail();
    $this->actingAs($leader)->post(route('groups.invites.store', $group));
    $invite = GroupInvitation::firstOrFail();

    $this->actingAs($leader)
        ->post(route('groups.leave', $group))
        ->assertRedirect(route('groups.index'));

    expect($group->fresh()->isArchived())->toBeTrue();
    expect($group->memberships()->count())->toBe(0);
    expect($invite->fresh()->isUsable())->toBeFalse();

    Event::assertDispatched(GroupMemberRemoved::class, fn (GroupMemberRemoved $e) => $e->user->id === $leader->id && $e->reason === 'left');
});

test('leader can remove a member and GroupMemberRemoved event is dispatched', function () {
    Event::fake([GroupMemberRemoved::class]);

    $leader = User::factory()->create();
    $member = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Removal Team']);
    $group = Group::firstOrFail();
    $group->memberships()->create(['user_id' => $member->id]);

    $this->actingAs($member)
        ->delete(route('groups.members.destroy', [$group, $leader]))
        ->assertForbidden();

    $this->actingAs($leader)
        ->delete(route('groups.members.destroy', [$group, $member]))
        ->assertRedirect();

    expect($group->fresh()->hasMember($member))->toBeFalse();

    Event::assertDispatched(GroupMemberRemoved::class, fn (GroupMemberRemoved $e) => $e->group->id === $group->id
        && $e->user->id === $member->id
        && $e->reason === 'removed');
});

test('removing a non-member or cross-group user returns 404', function () {
    $leader = User::factory()->create();
    $otherLeader = User::factory()->create();
    $outsider = User::factory()->create();
    $otherMember = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Primary Group']);
    $group = Group::where('name', 'Primary Group')->firstOrFail();

    $this->actingAs($otherLeader)->post(route('groups.store'), ['name' => 'Other Group']);
    $otherGroup = Group::where('name', 'Other Group')->firstOrFail();
    $otherGroup->memberships()->create(['user_id' => $otherMember->id]);

    $this->actingAs($leader)
        ->delete(route('groups.members.destroy', [$group, $outsider]))
        ->assertNotFound();

    $this->actingAs($leader)
        ->delete(route('groups.members.destroy', [$group, $otherMember]))
        ->assertNotFound();
});

test('leader cannot remove themselves via members.destroy and remains a member', function () {
    Event::fake([GroupMemberRemoved::class]);

    $leader = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Self Removal Team']);
    $group = Group::firstOrFail();

    $this->actingAs($leader)
        ->from(route('groups.settings', $group))
        ->delete(route('groups.members.destroy', [$group, $leader]))
        ->assertRedirect(route('groups.settings', $group))
        ->assertSessionHas('error');

    expect($group->fresh()->hasMember($leader))->toBeTrue();
    Event::assertNotDispatched(GroupMemberRemoved::class);
});

test('outsiders and archived groups return 404 for leave and members.destroy', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Active Group']);
    $activeGroup = Group::where('name', 'Active Group')->firstOrFail();
    $activeGroup->memberships()->create(['user_id' => $member->id]);

    $this->actingAs($outsider)
        ->post(route('groups.leave', $activeGroup))
        ->assertNotFound();

    $this->actingAs($outsider)
        ->delete(route('groups.members.destroy', [$activeGroup, $member]))
        ->assertNotFound();

    $activeGroup->update(['archived_at' => now()]);

    $this->actingAs($member)
        ->post(route('groups.leave', $activeGroup))
        ->assertNotFound();

    $this->actingAs($leader)
        ->delete(route('groups.members.destroy', [$activeGroup, $member]))
        ->assertNotFound();
});
