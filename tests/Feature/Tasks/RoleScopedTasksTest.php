<?php

use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function setupRoleScopedGroup(): array
{
    $groupLeader = User::factory()->create();
    $roleLeaderA = User::factory()->create();
    $roleMemberA = User::factory()->create();
    $roleLeaderB = User::factory()->create();
    $roleMemberB = User::factory()->create();
    $unroledMember = User::factory()->create();

    $group = Group::create([
        'name' => 'Scoped Roles Group',
        'creator_user_id' => $groupLeader->id,
        'leader_user_id' => $groupLeader->id,
    ]);

    foreach ([$groupLeader, $roleLeaderA, $roleMemberA, $roleLeaderB, $roleMemberB, $unroledMember] as $user) {
        $group->memberships()->create(['user_id' => $user->id]);
    }

    $roleA = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Backend',
        'leader_user_id' => $roleLeaderA->id,
    ]);
    $roleA->memberships()->create(['user_id' => $roleLeaderA->id]);
    $roleA->memberships()->create(['user_id' => $roleMemberA->id]);

    $roleB = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Frontend',
        'leader_user_id' => $roleLeaderB->id,
    ]);
    $roleB->memberships()->create(['user_id' => $roleLeaderB->id]);
    $roleB->memberships()->create(['user_id' => $roleMemberB->id]);

    $project = $group->projects()->create([
        'created_by' => $groupLeader->id,
        'title' => 'Core Platform',
    ]);

    return compact(
        'group',
        'project',
        'roleA',
        'roleB',
        'groupLeader',
        'roleLeaderA',
        'roleMemberA',
        'roleLeaderB',
        'roleMemberB',
        'unroledMember',
    );
}

test('role leader can create a task tagged to a role they lead assigned to a role member', function () {
    $fx = setupRoleScopedGroup();

    $this->actingAs($fx['roleLeaderA'])
        ->post(route('groups.tasks.store', $fx['group']), [
            'project_id' => $fx['project']->public_id,
            'role_id' => $fx['roleA']->id,
            'title' => 'Build API endpoint',
            'description' => 'Create REST endpoint',
            'assignee_user_id' => $fx['roleMemberA']->id,
            'priority' => Task::PRIORITY_HIGH,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $task = Task::firstOrFail();
    expect($task->role_id)->toBe($fx['roleA']->id)
        ->and($task->assignee?->id)->toBe($fx['roleMemberA']->id)
        ->and($task->created_by)->toBe($fx['roleLeaderA']->id)
        ->and($task->status)->toBe(Task::STATUS_TODO);
});

test('role leader can create an unassigned task in a role they lead', function () {
    $fx = setupRoleScopedGroup();

    $this->actingAs($fx['roleLeaderA'])
        ->post(route('groups.tasks.store', $fx['group']), [
            'project_id' => $fx['project']->public_id,
            'role_id' => $fx['roleA']->id,
            'title' => 'Backlog spike',
            'assignee_user_id' => null,
            'priority' => Task::PRIORITY_LOW,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $task = Task::firstOrFail();
    expect($task->role_id)->toBe($fx['roleA']->id)
        ->and($task->assignment)->toBeNull()
        ->and($task->assignee)->toBeNull();
});

test('role leader cannot assign role-tagged task to a group member outside that role', function () {
    $fx = setupRoleScopedGroup();

    $this->actingAs($fx['roleLeaderA'])
        ->post(route('groups.tasks.store', $fx['group']), [
            'project_id' => $fx['project']->public_id,
            'role_id' => $fx['roleA']->id,
            'title' => 'Wrong role member',
            'assignee_user_id' => $fx['roleMemberB']->id,
            'priority' => Task::PRIORITY_MEDIUM,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->actingAs($fx['roleLeaderA'])
        ->post(route('groups.tasks.store', $fx['group']), [
            'project_id' => $fx['project']->public_id,
            'role_id' => $fx['roleA']->id,
            'title' => 'Unroled member',
            'assignee_user_id' => $fx['unroledMember']->id,
            'priority' => Task::PRIORITY_MEDIUM,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(Task::count())->toBe(0);
});

test('role leader cannot create a task with no role_id or for a role they do not lead', function () {
    $fx = setupRoleScopedGroup();

    $this->actingAs($fx['roleLeaderA'])
        ->post(route('groups.tasks.store', $fx['group']), [
            'project_id' => $fx['project']->public_id,
            'title' => 'No role task',
            'assignee_user_id' => $fx['roleMemberA']->id,
            'priority' => Task::PRIORITY_MEDIUM,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->actingAs($fx['roleLeaderA'])
        ->post(route('groups.tasks.store', $fx['group']), [
            'project_id' => $fx['project']->public_id,
            'role_id' => $fx['roleB']->id,
            'title' => 'Other role task',
            'assignee_user_id' => $fx['roleMemberB']->id,
            'priority' => Task::PRIORITY_MEDIUM,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(Task::count())->toBe(0);
});

test('regular role member gets 403 when creating tasks', function () {
    $this->withoutVite();
    $fx = setupRoleScopedGroup();

    $this->actingAs($fx['roleMemberA'])
        ->post(route('groups.tasks.store', $fx['group']), [
            'project_id' => $fx['project']->public_id,
            'role_id' => $fx['roleA']->id,
            'title' => 'Unauthorized task',
            'assignee_user_id' => $fx['roleMemberA']->id,
            'priority' => Task::PRIORITY_MEDIUM,
        ])
        ->assertForbidden();

    expect(Task::count())->toBe(0);
});

test('role leader can update task in their role and cannot move it to another role or clear role_id', function () {
    $fx = setupRoleScopedGroup();

    $task = $fx['project']->tasks()->create([
        'created_by' => $fx['roleLeaderA']->id,
        'role_id' => $fx['roleA']->id,
        'title' => 'Original Title',
        'priority' => Task::PRIORITY_MEDIUM,
    ]);
    $task->assignment()->create(['user_id' => $fx['roleMemberA']->id]);

    $this->actingAs($fx['roleLeaderA'])
        ->patch(route('groups.tasks.update', [$fx['group'], $task]), [
            'title' => 'Updated Title',
            'priority' => Task::PRIORITY_URGENT,
            'assignee_user_id' => null,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $task->refresh();
    expect($task->title)->toBe('Updated Title')
        ->and($task->priority)->toBe(Task::PRIORITY_URGENT)
        ->and($task->assignment)->toBeNull();

    $this->actingAs($fx['roleLeaderA'])
        ->patch(route('groups.tasks.update', [$fx['group'], $task]), [
            'role_id' => $fx['roleB']->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($task->fresh()->role_id)->toBe($fx['roleA']->id);

    $this->actingAs($fx['roleLeaderA'])
        ->patch(route('groups.tasks.update', [$fx['group'], $task]), [
            'role_id' => null,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($task->fresh()->role_id)->toBe($fx['roleA']->id);
});

test('role leader can view and review tasks in their role but cannot review their own assigned task even without reviewer', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();
    $fx = setupRoleScopedGroup();

    $memberTask = $fx['project']->tasks()->create([
        'created_by' => $fx['roleLeaderA']->id,
        'role_id' => $fx['roleA']->id,
        'title' => 'Member backend task',
        'status' => Task::STATUS_FOR_REVIEW,
    ]);
    $memberTask->assignment()->create(['user_id' => $fx['roleMemberA']->id]);

    $this->actingAs($fx['roleLeaderA'])
        ->get(route('groups.tasks.show', [$fx['group'], $memberTask]))
        ->assertOk();

    $this->actingAs($fx['roleLeaderA'])
        ->patch(route('groups.tasks.status.update', [$fx['group'], $memberTask]), [
            'status' => Task::STATUS_COMPLETED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($memberTask->fresh()->status)->toBe(Task::STATUS_COMPLETED);

    $ownTask = $fx['project']->tasks()->create([
        'created_by' => $fx['roleLeaderA']->id,
        'role_id' => $fx['roleA']->id,
        'reviewer_user_id' => null,
        'title' => 'Role leader own task',
        'status' => Task::STATUS_FOR_REVIEW,
    ]);
    $ownTask->assignment()->create(['user_id' => $fx['roleLeaderA']->id]);

    $this->actingAs($fx['roleLeaderA'])
        ->get(route('groups.tasks.show', [$fx['group'], $ownTask]))
        ->assertOk();

    $this->actingAs($fx['roleLeaderA'])
        ->patch(route('groups.tasks.status.update', [$fx['group'], $ownTask]), [
            'status' => Task::STATUS_COMPLETED,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($ownTask->fresh()->status)->toBe(Task::STATUS_FOR_REVIEW);
});

test('role leader gets 403 when viewing or updating tasks in another role or general group tasks', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();
    $fx = setupRoleScopedGroup();

    $otherRoleTask = $fx['project']->tasks()->create([
        'created_by' => $fx['roleLeaderB']->id,
        'role_id' => $fx['roleB']->id,
        'title' => 'Frontend task',
    ]);

    $generalTask = $fx['project']->tasks()->create([
        'created_by' => $fx['groupLeader']->id,
        'role_id' => null,
        'title' => 'General task',
    ]);

    $this->actingAs($fx['roleLeaderA'])
        ->get(route('groups.tasks.show', [$fx['group'], $otherRoleTask]))
        ->assertForbidden();

    $this->actingAs($fx['roleLeaderA'])
        ->get(route('groups.tasks.show', [$fx['group'], $generalTask]))
        ->assertForbidden();

    $this->actingAs($fx['roleLeaderA'])
        ->patch(route('groups.tasks.update', [$fx['group'], $otherRoleTask]), [
            'title' => 'Hijack frontend',
        ])
        ->assertForbidden();

    $this->actingAs($fx['roleLeaderA'])
        ->patch(route('groups.tasks.update', [$fx['group'], $generalTask]), [
            'title' => 'Hijack general',
        ])
        ->assertForbidden();
});
