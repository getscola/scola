<?php

use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Queries\Groups\GroupWorkspaceQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createGroupWithMembers(User $leader, array $members = [], string $name = 'Research Group'): Group
{
    $group = Group::create([
        'name' => $name,
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    $group->memberships()->create(['user_id' => $leader->id]);

    foreach ($members as $member) {
        $group->memberships()->create(['user_id' => $member->id]);
    }

    return $group;
}

test('group leader can create, reject duplicates, rename, and delete custom roles while preserving tasks', function () {
    $leader = User::factory()->create();
    $group = createGroupWithMembers($leader);
    $project = Project::create([
        'group_id' => $group->id,
        'title' => 'Thesis Project',
        'created_by' => $leader->id,
    ]);

    // Create with surrounding whitespace
    $this->actingAs($leader)
        ->post(route('groups.roles.store', $group), ['name' => '  Frontend  '])
        ->assertRedirect()
        ->assertSessionHas('success');

    $role = GroupRole::query()->where('group_id', $group->id)->firstOrFail();
    expect($role->name)->toBe('Frontend');

    // Duplicate name rejected on create
    $this->actingAs($leader)
        ->post(route('groups.roles.store', $group), ['name' => 'Frontend'])
        ->assertRedirect()
        ->assertSessionHas('error', 'A role with that name already exists in this group.');

    // Create another role to test duplicate rename rejection
    $otherRole = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Backend',
    ]);

    $this->actingAs($leader)
        ->patch(route('groups.roles.update', [$group, $otherRole]), ['name' => 'Frontend'])
        ->assertRedirect()
        ->assertSessionHas('error', 'A role with that name already exists in this group.');

    // Rename succeeds with trimmed name
    $this->actingAs($leader)
        ->patch(route('groups.roles.update', [$group, $role]), ['name' => '  UI Team  '])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($role->fresh()->name)->toBe('UI Team');

    // Attach a task to the role
    $task = Task::create([
        'project_id' => $project->id,
        'role_id' => $role->id,
        'created_by' => $leader->id,
        'title' => 'Build dashboard',
        'priority' => Task::PRIORITY_MEDIUM,
        'status' => Task::STATUS_TODO,
    ]);

    // Delete role keeps task with role_id = null
    $this->actingAs($leader)
        ->delete(route('groups.roles.destroy', [$group, $role]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(GroupRole::find($role->id))->toBeNull();
    expect($task->fresh())->not->toBeNull();
    expect($task->fresh()->role_id)->toBeNull();
});

test('supports multi-role membership including group leader and designating or clearing role leader', function () {
    $leader = User::factory()->create();
    $alice = User::factory()->create();
    $group = createGroupWithMembers($leader, [$alice]);

    $designRole = GroupRole::create(['group_id' => $group->id, 'name' => 'Design']);
    $qaRole = GroupRole::create(['group_id' => $group->id, 'name' => 'QA']);

    // Assign both group leader and alice to Design, alice as Role Leader
    $this->actingAs($leader)
        ->put(route('groups.roles.members.sync', [$group, $designRole]), [
            'member_ids' => [$leader->id, $alice->id],
            'leader_user_id' => $alice->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Also assign both to QA, group leader as Role Leader
    $this->actingAs($leader)
        ->put(route('groups.roles.members.sync', [$group, $qaRole]), [
            'member_ids' => [$leader->id, $alice->id],
            'leader_user_id' => $leader->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($designRole->fresh()->leader_user_id)->toBe($alice->id);
    expect($designRole->members()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$leader->id, $alice->id])->sort()->values()->all());

    expect($qaRole->fresh()->leader_user_id)->toBe($leader->id);
    expect($qaRole->members()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$leader->id, $alice->id])->sort()->values()->all());

    // Clear Role Leader without deleting role or removing members
    $this->actingAs($leader)
        ->put(route('groups.roles.members.sync', [$group, $designRole]), [
            'member_ids' => [$leader->id, $alice->id],
            'leader_user_id' => null,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $freshDesign = $designRole->fresh();
    expect($freshDesign)->not->toBeNull();
    expect($freshDesign->leader_user_id)->toBeNull();
    expect($freshDesign->members()->count())->toBe(2);
});

test('sync rejects role leader not in member_ids and rejects non-group members', function () {
    $leader = User::factory()->create();
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $outsider = User::factory()->create();
    $group = createGroupWithMembers($leader, [$alice, $bob]);

    $role = GroupRole::create(['group_id' => $group->id, 'name' => 'Research']);

    // Option A violation: leader_user_id not in member_ids
    $this->actingAs($leader)
        ->put(route('groups.roles.members.sync', [$group, $role]), [
            'member_ids' => [$alice->id],
            'leader_user_id' => $bob->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'The Role Leader must be a member of the role.');

    // Non-group member rejected
    $this->actingAs($leader)
        ->put(route('groups.roles.members.sync', [$group, $role]), [
            'member_ids' => [$alice->id, $outsider->id],
            'leader_user_id' => null,
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'All role members must be active members of this group.');

    expect($role->fresh()->members()->count())->toBe(0);
    expect($role->fresh()->leader_user_id)->toBeNull();
});

test('removing member from role unassigns unfinished tasks in that role only', function () {
    $leader = User::factory()->create();
    $alice = User::factory()->create();
    $group = createGroupWithMembers($leader, [$alice]);
    $project = Project::create([
        'group_id' => $group->id,
        'title' => 'Capstone',
        'created_by' => $leader->id,
    ]);

    $roleA = GroupRole::create(['group_id' => $group->id, 'name' => 'Backend']);
    $roleB = GroupRole::create(['group_id' => $group->id, 'name' => 'Docs']);

    $roleA->members()->sync([$alice->id, $leader->id]);
    $roleB->members()->sync([$alice->id]);

    $unfinishedInRoleA = Task::create([
        'project_id' => $project->id,
        'role_id' => $roleA->id,
        'created_by' => $leader->id,
        'title' => 'API endpoint',
        'priority' => Task::PRIORITY_HIGH,
        'status' => Task::STATUS_IN_PROGRESS,
    ]);
    $completedInRoleA = Task::create([
        'project_id' => $project->id,
        'role_id' => $roleA->id,
        'created_by' => $leader->id,
        'title' => 'Schema migration',
        'priority' => Task::PRIORITY_MEDIUM,
        'status' => Task::STATUS_COMPLETED,
    ]);
    $unfinishedInRoleB = Task::create([
        'project_id' => $project->id,
        'role_id' => $roleB->id,
        'created_by' => $leader->id,
        'title' => 'Write README',
        'priority' => Task::PRIORITY_LOW,
        'status' => Task::STATUS_TODO,
    ]);

    TaskAssignment::create(['task_id' => $unfinishedInRoleA->id, 'user_id' => $alice->id]);
    TaskAssignment::create(['task_id' => $completedInRoleA->id, 'user_id' => $alice->id]);
    TaskAssignment::create(['task_id' => $unfinishedInRoleB->id, 'user_id' => $alice->id]);

    // Remove alice from roleA
    $this->actingAs($leader)
        ->put(route('groups.roles.members.sync', [$group, $roleA]), [
            'member_ids' => [$leader->id],
            'leader_user_id' => $leader->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('task_assignments', [
        'task_id' => $unfinishedInRoleA->id,
        'user_id' => $alice->id,
    ]);
    $this->assertDatabaseHas('task_assignments', [
        'task_id' => $completedInRoleA->id,
        'user_id' => $alice->id,
    ]);
    $this->assertDatabaseHas('task_assignments', [
        'task_id' => $unfinishedInRoleB->id,
        'user_id' => $alice->id,
    ]);
});

test('enforces authorization and group scoping for role endpoints', function () {
    $this->withoutVite();
    config(['inertia.testing.ensure_pages_exist' => false]);

    $leader = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $otherLeader = User::factory()->create();

    $group = createGroupWithMembers($leader, [$member], 'Group One');
    $otherGroup = createGroupWithMembers($otherLeader, [], 'Group Two');

    $role = GroupRole::create(['group_id' => $group->id, 'name' => 'Dev']);
    $otherRole = GroupRole::create(['group_id' => $otherGroup->id, 'name' => 'Ops']);

    // Non-leader member gets 403
    $this->actingAs($member)
        ->post(route('groups.roles.store', $group), ['name' => 'New'])
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('groups.roles.update', [$group, $role]), ['name' => 'Renamed'])
        ->assertForbidden();

    $this->actingAs($member)
        ->delete(route('groups.roles.destroy', [$group, $role]))
        ->assertForbidden();

    $this->actingAs($member)
        ->put(route('groups.roles.members.sync', [$group, $role]), [
            'member_ids' => [$member->id],
            'leader_user_id' => null,
        ])
        ->assertForbidden();

    // Cross-group role gets 404 (scopeBindings)
    $this->actingAs($leader)
        ->patch(route('groups.roles.update', [$group, $otherRole]), ['name' => 'Hijack'])
        ->assertNotFound();

    $this->actingAs($leader)
        ->delete(route('groups.roles.destroy', [$group, $otherRole]))
        ->assertNotFound();

    $this->actingAs($leader)
        ->put(route('groups.roles.members.sync', [$group, $otherRole]), [
            'member_ids' => [$leader->id],
            'leader_user_id' => null,
        ])
        ->assertNotFound();

    // Outsider gets 404
    $this->actingAs($outsider)
        ->post(route('groups.roles.store', $group), ['name' => 'Intrude'])
        ->assertNotFound();

    $this->actingAs($outsider)
        ->patch(route('groups.roles.update', [$group, $role]), ['name' => 'Intrude'])
        ->assertNotFound();

    $this->actingAs($outsider)
        ->delete(route('groups.roles.destroy', [$group, $role]))
        ->assertNotFound();

    $this->actingAs($outsider)
        ->put(route('groups.roles.members.sync', [$group, $role]), [
            'member_ids' => [$outsider->id],
            'leader_user_id' => null,
        ])
        ->assertNotFound();
});

test('workspace query includes ordered roles with leader and member_ids only when includeInvites is true', function () {
    $leader = User::factory()->create(['name' => 'Zoe Leader', 'email' => 'zoe@example.com']);
    $alice = User::factory()->create(['name' => 'Alice Member', 'email' => 'alice@example.com']);
    $group = createGroupWithMembers($leader, [$alice]);

    $qaRole = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'QA',
        'leader_user_id' => $alice->id,
    ]);
    $qaRole->members()->sync([$alice->id, $leader->id]);

    $backendRole = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Backend',
        'leader_user_id' => null,
    ]);

    $query = app(GroupWorkspaceQuery::class);

    $withoutInvites = $query->forGroup($group, includeInvites: false);
    expect($withoutInvites)->not->toHaveKey('roles');

    $withInvites = $query->forGroup($group, includeInvites: true);
    expect($withInvites)->toHaveKey('roles');
    expect($withInvites['roles'])->toHaveCount(2);

    // Ordered alphabetically by name
    expect($withInvites['roles'][0])->toMatchArray([
        'id' => $backendRole->id,
        'name' => 'Backend',
        'leader_user_id' => null,
        'leader' => null,
        'member_ids' => [],
    ]);

    expect($withInvites['roles'][1]['id'])->toBe($qaRole->id);
    expect($withInvites['roles'][1]['name'])->toBe('QA');
    expect($withInvites['roles'][1]['leader_user_id'])->toBe($alice->id);
    expect($withInvites['roles'][1]['leader'])->toBe([
        'id' => $alice->id,
        'name' => 'Alice Member',
        'email' => 'alice@example.com',
    ]);
    expect(collect($withInvites['roles'][1]['member_ids'])->sort()->values()->all())
        ->toBe(collect([$alice->id, $leader->id])->sort()->values()->all());
});
