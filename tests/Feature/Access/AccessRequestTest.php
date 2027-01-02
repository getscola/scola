<?php

use App\Actions\Access\CreateAccessRequestAction;
use App\Exceptions\Access\AccessRequestActionException;
use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makeAccessFixture(): array
{
    $leader = User::factory()->create();
    $roleLeader = User::factory()->create();
    $otherRoleLeader = User::factory()->create();
    $assignee = User::factory()->create();
    $reviewer = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Access Test Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    foreach ([$leader, $roleLeader, $otherRoleLeader, $assignee, $reviewer, $member] as $user) {
        $group->memberships()->create(['user_id' => $user->id]);
    }

    $backendRole = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Backend',
        'leader_user_id' => $roleLeader->id,
    ]);
    $backendRole->memberships()->create(['user_id' => $roleLeader->id]);
    $backendRole->memberships()->create(['user_id' => $assignee->id]);

    $frontendRole = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Frontend',
        'leader_user_id' => $otherRoleLeader->id,
    ]);
    $frontendRole->memberships()->create(['user_id' => $otherRoleLeader->id]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Core Platform',
    ]);

    $roleTask = $project->tasks()->create([
        'role_id' => $backendRole->id,
        'created_by' => $roleLeader->id,
        'reviewer_user_id' => $reviewer->id,
        'title' => 'Backend Secret Task',
        'description' => 'Backend internal details',
        'status' => Task::STATUS_TODO,
    ]);
    $roleTask->assignment()->create(['user_id' => $assignee->id]);

    $generalTask = $project->tasks()->create([
        'role_id' => null,
        'created_by' => $leader->id,
        'title' => 'General Leader Task',
        'description' => 'General group task details',
        'status' => Task::STATUS_TODO,
    ]);

    $frontendTask = $project->tasks()->create([
        'role_id' => $frontendRole->id,
        'created_by' => $otherRoleLeader->id,
        'title' => 'Frontend Secret Task',
        'status' => Task::STATUS_TODO,
    ]);

    return compact(
        'leader',
        'roleLeader',
        'otherRoleLeader',
        'assignee',
        'reviewer',
        'member',
        'outsider',
        'group',
        'backendRole',
        'frontendRole',
        'project',
        'roleTask',
        'generalTask',
        'frontendTask',
    );
}

test('database enforces status check, exactly-one-target check, and partial unique indexes', function () {
    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $member = $fixture['member'];
    $roleTask = $fixture['roleTask'];
    $backendRole = $fixture['backendRole'];

    expect(fn () => DB::transaction(fn () => DB::table('access_requests')->insert([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'group_role_id' => null,
        'status' => 'invalid_status',
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(fn () => DB::table('access_requests')->insert([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => null,
        'group_role_id' => null,
        'status' => AccessRequest::STATUS_PENDING,
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(fn () => DB::table('access_requests')->insert([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'group_role_id' => $backendRole->id,
        'status' => AccessRequest::STATUS_PENDING,
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);

    $pendingTaskReq = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);

    expect(fn () => DB::transaction(fn () => AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'status' => AccessRequest::STATUS_APPROVED,
    ])))->toThrow(QueryException::class);

    $pendingTaskReq->update(['status' => AccessRequest::STATUS_REVOKED]);

    $freshTaskReq = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);
    expect($freshTaskReq->exists)->toBeTrue();

    $pendingRoleReq = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'group_role_id' => $backendRole->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);

    expect(fn () => DB::transaction(fn () => AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'group_role_id' => $backendRole->id,
        'status' => AccessRequest::STATUS_PENDING,
    ])))->toThrow(QueryException::class);

    $pendingRoleReq->update(['status' => AccessRequest::STATUS_DENIED]);

    $freshRoleReq = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'group_role_id' => $backendRole->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);
    expect($freshRoleReq->exists)->toBeTrue();
});

test('guests, non-members, broken UUIDs, and cross-group links receive redirect or 404', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $member = $fixture['member'];
    $outsider = $fixture['outsider'];
    $roleTask = $fixture['roleTask'];
    $backendRole = $fixture['backendRole'];

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $leader->id]);

    $accessRequest = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);

    $this->get(route('groups.access-requests.index', $group))
        ->assertRedirect(route('login'));

    $this->actingAs($outsider)
        ->get(route('groups.access-requests.index', $group))
        ->assertNotFound();

    $this->actingAs($outsider)
        ->post(route('groups.tasks.access-requests.store', [$group, $roleTask]))
        ->assertNotFound();

    $this->actingAs($outsider)
        ->post(route('groups.roles.access-requests.store', [$group, $backendRole]))
        ->assertNotFound();

    $this->actingAs($outsider)
        ->post(route('groups.access-requests.decide', [$group, $accessRequest]), ['status' => AccessRequest::STATUS_APPROVED])
        ->assertNotFound();

    $this->actingAs($outsider)
        ->post(route('groups.access-requests.revoke', [$group, $accessRequest]))
        ->assertNotFound();

    $this->actingAs($leader)
        ->post("/groups/{$group->public_id}/tasks/".Str::orderedUuid().'/access-requests')
        ->assertNotFound();

    $this->actingAs($leader)
        ->post(route('groups.access-requests.decide', [$otherGroup, $accessRequest]), ['status' => AccessRequest::STATUS_APPROVED])
        ->assertNotFound();
});

test('regular members and unrelated role leaders receive 403 before validation', function () {
    $this->withoutVite();

    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $member = $fixture['member'];
    $roleLeader = $fixture['roleLeader'];
    $otherRoleLeader = $fixture['otherRoleLeader'];
    $leader = $fixture['leader'];
    $assignee = $fixture['assignee'];
    $reviewer = $fixture['reviewer'];
    $roleTask = $fixture['roleTask'];
    $generalTask = $fixture['generalTask'];
    $backendRole = $fixture['backendRole'];

    $this->actingAs($member)
        ->get(route('groups.access-requests.index', $group))
        ->assertForbidden();

    foreach ([$leader, $roleLeader, $assignee, $reviewer] as $privilegedUser) {
        $this->actingAs($privilegedUser)
            ->post(route('groups.tasks.access-requests.store', [$group, $roleTask]))
            ->assertForbidden();
    }

    foreach ([$leader, $roleLeader] as $privilegedRoleUser) {
        $this->actingAs($privilegedRoleUser)
            ->post(route('groups.roles.access-requests.store', [$group, $backendRole]))
            ->assertForbidden();
    }

    $taskRequest = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);

    $generalRequest = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $generalTask->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);

    // Invalid status payload must still yield 403 before validation runs.
    $this->actingAs($member)
        ->post(route('groups.access-requests.decide', [$group, $taskRequest]), ['status' => 'bogus'])
        ->assertForbidden();

    $this->actingAs($otherRoleLeader)
        ->post(route('groups.access-requests.decide', [$group, $taskRequest]), ['status' => 'bogus'])
        ->assertForbidden();

    $this->actingAs($roleLeader)
        ->post(route('groups.access-requests.decide', [$group, $generalRequest]), ['status' => AccessRequest::STATUS_APPROVED])
        ->assertForbidden();

    $this->actingAs($otherRoleLeader)
        ->post(route('groups.access-requests.revoke', [$group, $taskRequest]))
        ->assertForbidden();
});

test('duplicate pending or approved requests return a friendly banner error', function () {
    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $member = $fixture['member'];
    $roleTask = $fixture['roleTask'];
    $backendRole = $fixture['backendRole'];

    $this->actingAs($member)
        ->post(route('groups.tasks.access-requests.store', [$group, $roleTask]), ['reason' => 'Need context'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->post(route('groups.tasks.access-requests.store', [$group, $roleTask]), ['reason' => 'Trying again'])
        ->assertRedirect()
        ->assertSessionHas('error', 'You already have a pending access request for this task.');

    AccessRequest::where('task_id', $roleTask->id)->update(['status' => AccessRequest::STATUS_APPROVED]);

    $this->actingAs($member)
        ->post(route('groups.tasks.access-requests.store', [$group, $roleTask]))
        ->assertRedirect()
        ->assertSessionHas('error', 'You already have approved read-only access to this task.');

    $this->actingAs($member)
        ->post(route('groups.roles.access-requests.store', [$group, $backendRole]), ['reason' => 'Want board view'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->post(route('groups.roles.access-requests.store', [$group, $backendRole]))
        ->assertRedirect()
        ->assertSessionHas('error', 'You already have a pending access request for this role task board.');

    AccessRequest::where('group_role_id', $backendRole->id)->update(['status' => AccessRequest::STATUS_APPROVED]);

    $this->actingAs($member)
        ->post(route('groups.roles.access-requests.store', [$group, $backendRole]))
        ->assertRedirect()
        ->assertSessionHas('error', 'You already have approved read-only access to this role task board.');
});

test('access requests index is scoped to group leader and led role leaders', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $roleLeader = $fixture['roleLeader'];
    $member = $fixture['member'];

    $backendTaskReq = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $fixture['roleTask']->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);
    $backendRoleReq = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'group_role_id' => $fixture['backendRole']->id,
        'status' => AccessRequest::STATUS_APPROVED,
    ]);
    $frontendTaskReq = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $fixture['frontendTask']->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);
    $generalTaskReq = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $fixture['generalTask']->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);

    $this->actingAs($leader)
        ->get(route('groups.access-requests.index', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('access-requests/index')
            ->has('group')
            ->has('access_requests', 4)
        );

    $this->actingAs($leader)
        ->get(route('groups.access-requests.index', [$group, 'status' => AccessRequest::STATUS_PENDING]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('access-requests/index')
            ->has('group')
            ->has('access_requests', 3)
        );

    $this->actingAs($roleLeader)
        ->get(route('groups.access-requests.index', $group))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($backendTaskReq, $backendRoleReq, $frontendTaskReq, $generalTaskReq) {
            $page->component('access-requests/index')->has('group')->has('access_requests', 2);
            $ids = collect($page->toArray()['props']['access_requests'])->pluck('id')->all();
            expect($ids)->toContain($backendTaskReq->id, $backendRoleReq->id)
                ->not->toContain($frontendTaskReq->id, $generalTaskReq->id);
        });
});

test('approved task viewer has strictly read-only access and cannot mutate task', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $roleLeader = $fixture['roleLeader'];
    $member = $fixture['member'];
    $project = $fixture['project'];
    $roleTask = $fixture['roleTask'];

    $this->actingAs($member)
        ->get(route('groups.tasks.show', [$group, $roleTask]))
        ->assertForbidden();

    $this->actingAs($member)
        ->post(route('groups.tasks.access-requests.store', [$group, $roleTask]), ['reason' => 'Reviewing API contract'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $accessRequest = AccessRequest::where('task_id', $roleTask->id)->firstOrFail();

    $this->actingAs($roleLeader)
        ->post(route('groups.access-requests.decide', [$group, $accessRequest]), ['status' => AccessRequest::STATUS_APPROVED])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($accessRequest->fresh()->status)->toBe(AccessRequest::STATUS_APPROVED)
        ->and($accessRequest->fresh()->decided_by)->toBe($roleLeader->id)
        ->and($accessRequest->fresh()->decided_at)->not->toBeNull();

    $this->actingAs($member)
        ->get(route('groups.tasks.show', [$group, $roleTask]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->where('task.public_id', $roleTask->public_id)
            ->where('task.title', 'Backend Secret Task')
            ->where('allowed_status_transitions', [])
            ->has('can_review')
            ->where('is_read_only_viewer', true)
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions')
            ->has('feedback')
            ->has('extension_requests')
            ->has('clarifications')
        );

    $this->actingAs($member)
        ->get(route('groups.projects.show', [$group, $project]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/show')
            ->has('group')
            ->has('project')
            ->has('tasks', 1)
            ->where('tasks.0.public_id', $roleTask->public_id)
        );

    // Approved read-only viewer cannot mutate task metadata or status.
    $this->actingAs($member)
        ->patch(route('groups.tasks.update', [$group, $roleTask]), ['title' => 'Hacked Title'])
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('groups.tasks.status.update', [$group, $roleTask]), ['status' => Task::STATUS_IN_PROGRESS])
        ->assertForbidden();

    // Revoking immediately blocks further access.
    $this->actingAs($roleLeader)
        ->post(route('groups.access-requests.revoke', [$group, $accessRequest]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($accessRequest->fresh()->status)->toBe(AccessRequest::STATUS_REVOKED);

    $this->actingAs($member)
        ->get(route('groups.tasks.show', [$group, $roleTask]))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('groups.projects.show', [$group, $project]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/show')
            ->has('group')
            ->has('project')
            ->has('tasks', 0)
        );
});

test('approved role board viewer can view role board and role tasks read-only until revoked', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $member = $fixture['member'];
    $backendRole = $fixture['backendRole'];
    $roleTask = $fixture['roleTask'];
    $frontendTask = $fixture['frontendTask'];
    $project = $fixture['project'];

    $this->actingAs($member)
        ->get(route('groups.roles.tasks', [$group, $backendRole]))
        ->assertForbidden();

    $this->actingAs($member)
        ->post(route('groups.roles.access-requests.store', [$group, $backendRole]))
        ->assertRedirect()
        ->assertSessionHas('success');

    $accessRequest = AccessRequest::where('group_role_id', $backendRole->id)->firstOrFail();

    $this->actingAs($leader)
        ->post(route('groups.access-requests.decide', [$group, $accessRequest]), ['status' => AccessRequest::STATUS_APPROVED])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->get(route('groups.roles.tasks', [$group, $backendRole]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/role-tasks')
            ->has('group')
            ->has('role')
            ->has('tasks', 1)
            ->where('tasks.0.public_id', $roleTask->public_id)
        );

    $this->actingAs($member)
        ->get(route('groups.tasks.show', [$group, $roleTask]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->has('task')
            ->where('is_read_only_viewer', true)
            ->where('allowed_status_transitions', [])
            ->has('can_review')
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions')
            ->has('feedback')
            ->has('extension_requests')
            ->has('clarifications')
        );

    $this->actingAs($member)
        ->get(route('groups.tasks.show', [$group, $frontendTask]))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('groups.projects.show', [$group, $project]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/show')
            ->has('group')
            ->has('project')
            ->has('tasks', 1)
            ->where('tasks.0.public_id', $roleTask->public_id)
        );

    $this->actingAs($member)
        ->patch(route('groups.tasks.status.update', [$group, $roleTask]), ['status' => Task::STATUS_IN_PROGRESS])
        ->assertForbidden();

    $this->actingAs($leader)
        ->post(route('groups.access-requests.revoke', [$group, $accessRequest]))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->get(route('groups.roles.tasks', [$group, $backendRole]))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('groups.tasks.show', [$group, $roleTask]))
        ->assertForbidden();
});

test('denying an access request keeps access blocked and prevents re-deciding', function () {
    $this->withoutVite();

    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $member = $fixture['member'];
    $roleTask = $fixture['roleTask'];

    $accessRequest = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);

    $this->actingAs($leader)
        ->post(route('groups.access-requests.decide', [$group, $accessRequest]), ['status' => AccessRequest::STATUS_DENIED])
        ->assertRedirect()
        ->assertSessionHas('success', 'Access request denied.');

    expect($accessRequest->fresh()->status)->toBe(AccessRequest::STATUS_DENIED);

    $this->actingAs($member)
        ->get(route('groups.tasks.show', [$group, $roleTask]))
        ->assertForbidden();

    $this->actingAs($leader)
        ->post(route('groups.access-requests.decide', [$group, $accessRequest]), ['status' => AccessRequest::STATUS_APPROVED])
        ->assertRedirect()
        ->assertSessionHas('error', 'Only pending access requests can be decided.');

    $this->actingAs($leader)
        ->post(route('groups.access-requests.revoke', [$group, $accessRequest]))
        ->assertRedirect()
        ->assertSessionHas('error', 'Only approved access requests can be revoked.');

    // Re-requesting after denial is allowed.
    $this->actingAs($member)
        ->post(route('groups.tasks.access-requests.store', [$group, $roleTask]), ['reason' => 'Updated justification'])
        ->assertRedirect()
        ->assertSessionHas('success');
});

test('member leave and removal revoke pending and approved access requests in that group only', function () {
    $fixture = makeAccessFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $member = $fixture['member'];
    $assignee = $fixture['assignee'];
    $roleTask = $fixture['roleTask'];
    $backendRole = $fixture['backendRole'];
    $frontendTask = $fixture['frontendTask'];

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $leader->id]);
    $otherGroup->memberships()->create(['user_id' => $member->id]);
    $otherGroup->memberships()->create(['user_id' => $assignee->id]);
    $otherProject = $otherGroup->projects()->create(['created_by' => $leader->id, 'title' => 'Other Project']);
    $otherTask = $otherProject->tasks()->create(['created_by' => $leader->id, 'title' => 'Other Task']);

    $memberApproved = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $roleTask->id,
        'status' => AccessRequest::STATUS_APPROVED,
    ]);
    $memberPending = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'group_role_id' => $backendRole->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);
    $memberDenied = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $member->id,
        'task_id' => $frontendTask->id,
        'status' => AccessRequest::STATUS_DENIED,
    ]);
    $memberOtherGroup = AccessRequest::create([
        'group_id' => $otherGroup->id,
        'requester_id' => $member->id,
        'task_id' => $otherTask->id,
        'status' => AccessRequest::STATUS_APPROVED,
    ]);

    $this->actingAs($member)
        ->post(route('groups.leave', $group))
        ->assertRedirect();

    expect($memberApproved->fresh()->status)->toBe(AccessRequest::STATUS_REVOKED)
        ->and($memberPending->fresh()->status)->toBe(AccessRequest::STATUS_REVOKED)
        ->and($memberDenied->fresh()->status)->toBe(AccessRequest::STATUS_DENIED)
        ->and($memberOtherGroup->fresh()->status)->toBe(AccessRequest::STATUS_APPROVED);

    // Rejoining does not restore old view access.
    $group->memberships()->create(['user_id' => $member->id]);
    $this->actingAs($member)
        ->get(route('groups.tasks.show', [$group, $roleTask]))
        ->assertForbidden();

    // Now test removal flow.
    $removedApproved = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $assignee->id,
        'task_id' => $frontendTask->id,
        'status' => AccessRequest::STATUS_APPROVED,
    ]);
    $removedPending = AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $assignee->id,
        'group_role_id' => $fixture['frontendRole']->id,
        'status' => AccessRequest::STATUS_PENDING,
    ]);
    $removedOtherGroup = AccessRequest::create([
        'group_id' => $otherGroup->id,
        'requester_id' => $assignee->id,
        'task_id' => $otherTask->id,
        'status' => AccessRequest::STATUS_APPROVED,
    ]);

    $this->actingAs($leader)
        ->delete(route('groups.members.destroy', [$group, $assignee]))
        ->assertRedirect();

    expect($removedApproved->fresh()->status)->toBe(AccessRequest::STATUS_REVOKED)
        ->and($removedApproved->fresh()->decided_by)->toBe($leader->id)
        ->and($removedPending->fresh()->status)->toBe(AccessRequest::STATUS_REVOKED)
        ->and($removedOtherGroup->fresh()->status)->toBe(AccessRequest::STATUS_APPROVED);
});

test('create action throws friendly exception on duplicate active request', function () {
    $fixture = makeAccessFixture();
    $action = app(CreateAccessRequestAction::class);

    $action->forTask($fixture['group'], $fixture['roleTask'], $fixture['member'], 'First');

    expect(fn () => $action->forTask($fixture['group'], $fixture['roleTask'], $fixture['member'], 'Second'))
        ->toThrow(AccessRequestActionException::class, 'You already have a pending access request for this task.');
});
