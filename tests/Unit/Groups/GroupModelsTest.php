<?php

use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('group generates an opaque ordered uuid public_id and uses it as route key', function () {
    $user = User::factory()->create();

    $group = Group::create([
        'name' => 'Thesis Team',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);

    expect($group->public_id)->toBeString()->not->toBeEmpty();
    expect($group->getRouteKeyName())->toBe('public_id');
    expect($group->isArchived())->toBeFalse();
    expect($group->isLeader($user))->toBeTrue();
});

test('group_members enforces unique user per group at the database level', function () {
    $user = User::factory()->create();
    $group = Group::create([
        'name' => 'Capstone',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);

    GroupMember::create(['group_id' => $group->id, 'user_id' => $user->id]);

    expect(fn () => GroupMember::create(['group_id' => $group->id, 'user_id' => $user->id]))
        ->toThrow(QueryException::class);
});

test('group_invitation isUsable checks revoked_at and expires_at', function () {
    $user = User::factory()->create();
    $group = Group::create([
        'name' => 'Lab Group',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);

    $valid = GroupInvitation::create([
        'group_id' => $group->id,
        'code' => 'ABCD2345',
        'expires_at' => now()->addHour(),
    ]);

    $expired = GroupInvitation::create([
        'group_id' => $group->id,
        'code' => 'EXPD2345',
        'expires_at' => now()->subMinute(),
    ]);

    $revoked = GroupInvitation::create([
        'group_id' => $group->id,
        'code' => 'REVK2345',
        'expires_at' => now()->addHour(),
        'revoked_at' => now(),
    ]);

    expect($valid->isUsable())->toBeTrue();
    expect($expired->isUsable())->toBeFalse();
    expect($revoked->isUsable())->toBeFalse();
});

test('user exposes groups and ledGroups relationships and role_assignments records history', function () {
    $leader = User::factory()->create();
    $group = Group::create([
        'name' => 'Alpha',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id]);
    RoleAssignment::create([
        'group_id' => $group->id,
        'user_id' => $leader->id,
        'role_name' => 'Group Leader',
    ]);

    expect($leader->groups()->count())->toBe(1);
    expect($leader->ledGroups()->count())->toBe(1);
    expect($group->hasMember($leader))->toBeTrue();
    expect($group->roleAssignments()->count())->toBe(1);
});
