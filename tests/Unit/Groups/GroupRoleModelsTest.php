<?php

use App\Models\Group;
use App\Models\GroupRole;
use App\Models\GroupRoleMember;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('group role relationships and leader/member helpers work as expected', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $group = Group::create([
        'name' => 'Alpha Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    $role = $group->roles()->create([
        'name' => 'Backend',
        'leader_user_id' => $leader->id,
    ]);

    GroupRoleMember::create([
        'role_id' => $role->id,
        'user_id' => $member->id,
    ]);

    $project = Project::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'title' => 'Core API',
    ]);

    $task = Task::create([
        'project_id' => $project->id,
        'role_id' => $role->id,
        'created_by' => $leader->id,
        'title' => 'Create schema',
    ]);

    expect($group->roles)->toHaveCount(1)
        ->and($role->group->id)->toBe($group->id)
        ->and($role->leader?->id)->toBe($leader->id)
        ->and($role->isLeader($leader))->toBeTrue()
        ->and($role->isLeader($member))->toBeFalse()
        ->and($role->hasMember($member))->toBeTrue()
        ->and($role->hasMember($outsider))->toBeFalse()
        ->and($role->members)->toHaveCount(1)
        ->and($role->memberships)->toHaveCount(1)
        ->and($role->tasks)->toHaveCount(1)
        ->and($role->memberships->first()->role->id)->toBe($role->id)
        ->and($role->memberships->first()->user->id)->toBe($member->id)
        ->and($member->groupRoles)->toHaveCount(1)
        ->and($member->groupRoles->first()->id)->toBe($role->id)
        ->and($leader->ledRoles)->toHaveCount(1)
        ->and($leader->ledRoles->first()->id)->toBe($role->id)
        ->and($task->role?->id)->toBe($role->id);
});

test('group_roles enforces unique name per group while allowing same name in another group', function () {
    $user = User::factory()->create();
    $groupA = Group::create([
        'name' => 'Group A',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);
    $groupB = Group::create([
        'name' => 'Group B',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);

    GroupRole::create([
        'group_id' => $groupA->id,
        'name' => 'Frontend',
    ]);

    $sameNameOtherGroup = GroupRole::create([
        'group_id' => $groupB->id,
        'name' => 'Frontend',
    ]);

    expect($sameNameOtherGroup->name)->toBe('Frontend')
        ->and(fn () => GroupRole::create([
            'group_id' => $groupA->id,
            'name' => 'Frontend',
        ]))->toThrow(QueryException::class);
});

test('group_role_members enforces unique (role_id, user_id)', function () {
    $user = User::factory()->create();
    $group = Group::create([
        'name' => 'Gamma Group',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);
    $role = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'QA',
    ]);

    GroupRoleMember::create([
        'role_id' => $role->id,
        'user_id' => $user->id,
    ]);

    expect(fn () => GroupRoleMember::create([
        'role_id' => $role->id,
        'user_id' => $user->id,
    ]))->toThrow(QueryException::class);
});

test('deleting a group role sets tasks.role_id to null without deleting the task', function () {
    $user = User::factory()->create();
    $group = Group::create([
        'name' => 'Delta Group',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);
    $role = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Design',
    ]);
    $project = Project::create([
        'group_id' => $group->id,
        'created_by' => $user->id,
        'title' => 'UI Revamp',
    ]);
    $task = Task::create([
        'project_id' => $project->id,
        'role_id' => $role->id,
        'created_by' => $user->id,
        'title' => 'Update buttons',
    ]);

    $role->delete();
    $task->refresh();

    expect(Task::find($task->id))->not->toBeNull()
        ->and($task->role_id)->toBeNull();
});
