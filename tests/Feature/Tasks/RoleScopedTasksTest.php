<?php

use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\User;
use App\Queries\Tasks\GroupTasksQuery;
use App\Queries\Tasks\MyTasksQuery;
use App\Queries\Tasks\ProjectDetailQuery;
use App\Queries\Tasks\TaskDetailQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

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

test('group leader and role leader can view role task board with role isolation and filters', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();
    $fx = setupRoleScopedGroup();

    $roleATodoUrgent = $fx['project']->tasks()->create([
        'created_by' => $fx['roleLeaderA']->id,
        'role_id' => $fx['roleA']->id,
        'title' => 'Backend urgent todo',
        'status' => Task::STATUS_TODO,
        'priority' => Task::PRIORITY_URGENT,
    ]);
    $roleATodoUrgent->assignment()->create(['user_id' => $fx['roleMemberA']->id]);

    $roleAInProgressLow = $fx['project']->tasks()->create([
        'created_by' => $fx['roleLeaderA']->id,
        'role_id' => $fx['roleA']->id,
        'title' => 'Backend low in progress',
        'status' => Task::STATUS_IN_PROGRESS,
        'priority' => Task::PRIORITY_LOW,
    ]);

    $fx['project']->tasks()->create([
        'created_by' => $fx['roleLeaderB']->id,
        'role_id' => $fx['roleB']->id,
        'title' => 'Frontend task',
        'status' => Task::STATUS_TODO,
        'priority' => Task::PRIORITY_URGENT,
    ]);

    $fx['project']->tasks()->create([
        'created_by' => $fx['groupLeader']->id,
        'role_id' => null,
        'title' => 'General task',
        'status' => Task::STATUS_TODO,
        'priority' => Task::PRIORITY_URGENT,
    ]);

    foreach ([$fx['groupLeader'], $fx['roleLeaderA']] as $viewer) {
        $this->actingAs($viewer)
            ->get(route('groups.roles.tasks', [$fx['group'], $fx['roleA']]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tasks/role-tasks')
                ->where('group.public_id', $fx['group']->public_id)
                ->where('role.id', $fx['roleA']->id)
                ->where('role.name', 'Backend')
                ->where('role.leader_user_id', $fx['roleLeaderA']->id)
                ->has('tasks', 2)
                ->where('tasks.0.public_id', $roleATodoUrgent->public_id)
                ->where('tasks.0.role.id', $fx['roleA']->id)
                ->where('tasks.0.role.name', 'Backend')
                ->where('tasks.1.public_id', $roleAInProgressLow->public_id)
            );
    }

    $this->actingAs($fx['roleLeaderA'])
        ->get(route('groups.roles.tasks', [
            'group' => $fx['group'],
            'role' => $fx['roleA'],
            'status' => Task::STATUS_IN_PROGRESS,
            'priority' => Task::PRIORITY_LOW,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/role-tasks')
            ->has('group')
            ->has('role')
            ->has('tasks', 1)
            ->where('tasks.0.public_id', $roleAInProgressLow->public_id)
        );
});

test('regular role member gets 403 on role task board', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();
    $fx = setupRoleScopedGroup();

    $this->actingAs($fx['roleMemberA'])
        ->get(route('groups.roles.tasks', [$fx['group'], $fx['roleA']]))
        ->assertForbidden();
});

test('role leader of role A gets 403 on role B task board', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();
    $fx = setupRoleScopedGroup();

    $this->actingAs($fx['roleLeaderA'])
        ->get(route('groups.roles.tasks', [$fx['group'], $fx['roleB']]))
        ->assertForbidden();
});

test('role task board rejects guests non-members and cross-group role ids', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();
    $fx = setupRoleScopedGroup();

    $outsider = User::factory()->create();
    $otherLeader = User::factory()->create();
    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $otherLeader->id,
        'leader_user_id' => $otherLeader->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $otherLeader->id]);
    $otherRole = GroupRole::create([
        'group_id' => $otherGroup->id,
        'name' => 'Design',
        'leader_user_id' => $otherLeader->id,
    ]);

    $this->get(route('groups.roles.tasks', [$fx['group'], $fx['roleA']]))
        ->assertRedirect(route('login'));

    $this->actingAs($outsider)
        ->get(route('groups.roles.tasks', [$fx['group'], $fx['roleA']]))
        ->assertNotFound();

    $this->actingAs($fx['groupLeader'])
        ->get(route('groups.roles.tasks', [$fx['group'], $otherRole]))
        ->assertNotFound();
});

test('project detail query shows role leader all tasks in their role without leaking other roles or general tasks', function () {
    $fx = setupRoleScopedGroup();

    $peerTask = $fx['project']->tasks()->create([
        'created_by' => $fx['groupLeader']->id,
        'role_id' => $fx['roleA']->id,
        'title' => 'Role A peer task',
    ]);
    $peerTask->assignment()->create(['user_id' => $fx['roleMemberA']->id]);

    $unassignedTask = $fx['project']->tasks()->create([
        'created_by' => $fx['groupLeader']->id,
        'role_id' => $fx['roleA']->id,
        'title' => 'Role A unassigned task',
    ]);

    $fx['project']->tasks()->create([
        'created_by' => $fx['roleLeaderB']->id,
        'role_id' => $fx['roleB']->id,
        'title' => 'Role B task',
    ]);

    $fx['project']->tasks()->create([
        'created_by' => $fx['groupLeader']->id,
        'role_id' => null,
        'title' => 'General task',
    ]);

    $result = app(ProjectDetailQuery::class)->forProject($fx['project'], $fx['roleLeaderA']);
    $taskTitles = array_column($result['tasks'], 'title');

    expect($taskTitles)->toBe(['Role A peer task', 'Role A unassigned task'])
        ->and($result['tasks'][0]['role'])->toBe([
            'id' => $fx['roleA']->id,
            'name' => 'Backend',
        ])
        ->and($result['tasks'][1]['role'])->toBe([
            'id' => $fx['roleA']->id,
            'name' => 'Backend',
        ]);

    $leaderResult = app(ProjectDetailQuery::class)->forProject($fx['project'], $fx['groupLeader']);
    $generalPayload = collect($leaderResult['tasks'])->firstWhere('title', 'General task');
    expect($leaderResult['tasks'])->toHaveCount(4)
        ->and($generalPayload['role'])->toBeNull();
});

test('group tasks query filters by role and my tasks and task detail queries include role metadata', function () {
    $fx = setupRoleScopedGroup();

    $roleATask = $fx['project']->tasks()->create([
        'created_by' => $fx['groupLeader']->id,
        'role_id' => $fx['roleA']->id,
        'title' => 'Backend task',
    ]);
    $roleATask->assignment()->create(['user_id' => $fx['roleMemberA']->id]);

    $roleBTask = $fx['project']->tasks()->create([
        'created_by' => $fx['groupLeader']->id,
        'role_id' => $fx['roleB']->id,
        'title' => 'Frontend task',
    ]);
    $roleBTask->assignment()->create(['user_id' => $fx['roleMemberB']->id]);

    $generalTask = $fx['project']->tasks()->create([
        'created_by' => $fx['groupLeader']->id,
        'role_id' => null,
        'title' => 'General task',
    ]);
    $generalTask->assignment()->create(['user_id' => $fx['roleMemberA']->id]);

    $groupFiltered = app(GroupTasksQuery::class)->forGroup($fx['group'], ['role' => (string) $fx['roleA']->id]);
    expect($groupFiltered['tasks'])->toHaveCount(1)
        ->and($groupFiltered['tasks'][0]['public_id'])->toBe($roleATask->public_id)
        ->and($groupFiltered['tasks'][0]['role'])->toBe([
            'id' => $fx['roleA']->id,
            'name' => 'Backend',
        ]);

    $groupAll = app(GroupTasksQuery::class)->forGroup($fx['group'], ['role' => 'not-a-number']);
    expect($groupAll['tasks'])->toHaveCount(3);

    $myTasks = app(MyTasksQuery::class)->forUserInGroup($fx['roleMemberA'], $fx['group']);
    expect($myTasks['tasks'])->toHaveCount(2)
        ->and($myTasks['tasks'][0]['role'])->toBe([
            'id' => $fx['roleA']->id,
            'name' => 'Backend',
        ])
        ->and($myTasks['tasks'][1]['role'])->toBeNull();

    $detail = app(TaskDetailQuery::class)->forTask($fx['group'], $roleATask, $fx['roleLeaderA']);
    expect($detail['task']['role'])->toBe([
        'id' => $fx['roleA']->id,
        'name' => 'Backend',
    ]);

    $generalDetail = app(TaskDetailQuery::class)->forTask($fx['group'], $generalTask, $fx['groupLeader']);
    expect($generalDetail['task']['role'])->toBeNull();
});
