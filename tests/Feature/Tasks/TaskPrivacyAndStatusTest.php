<?php

use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeTaskFixture(array $taskAttributes = [], ?User $assignee = null, ?User $reviewer = null): array
{
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $peer = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Privacy Test Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $member->id]);
    $group->memberships()->create(['user_id' => $peer->id]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Capstone Project',
    ]);

    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Secret Task Title',
        'description' => 'Sensitive instructions',
        'priority' => Task::PRIORITY_HIGH,
        'status' => Task::STATUS_TODO,
        'reviewer_user_id' => $reviewer?->id,
        ...$taskAttributes,
    ]);

    if ($assignee !== null) {
        $task->assignment()->create(['user_id' => $assignee->id]);
    }

    return compact('leader', 'member', 'peer', 'outsider', 'group', 'project', 'task');
}

test('guests, non-members, broken UUIDs, and cross-group links receive redirect or 404', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $fixture = makeTaskFixture();
    $group = $fixture['group'];
    $task = $fixture['task'];
    $outsider = $fixture['outsider'];
    $leader = $fixture['leader'];

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $leader->id]);

    $this->get(route('groups.tasks.show', [$group, $task]))
        ->assertRedirect(route('login'));

    $this->actingAs($outsider)
        ->get(route('groups.tasks.show', [$group, $task]))
        ->assertNotFound();

    $this->actingAs($leader)
        ->get("/groups/{$group->public_id}/tasks/".Str::orderedUuid())
        ->assertNotFound();

    $this->actingAs($leader)
        ->get(route('groups.tasks.show', [$otherGroup, $task]))
        ->assertNotFound();
});

test('unauthorized active group member receives 403 with zero leaked task metadata', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $owner = User::factory()->create();
    $peer = User::factory()->create();

    $group = Group::create([
        'name' => 'Strict Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $owner->id]);
    $group->memberships()->create(['user_id' => $peer->id]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Private Project',
    ]);

    $peerTask = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Confidential Owner Task',
        'description' => 'Must never leak to peer',
    ]);
    $peerTask->assignment()->create(['user_id' => $owner->id]);

    $unassignedTask = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Unassigned Secret Task',
        'description' => 'Must never leak to regular member',
    ]);

    $this->actingAs($peer)
        ->get(route('groups.tasks.show', [$group, $peerTask]))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 403)
            ->missing('task')
            ->missing('project')
            ->missing('allowed_status_transitions')
        );

    $this->actingAs($peer)
        ->get(route('groups.tasks.show', [$group, $unassignedTask]))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 403)
            ->missing('task')
            ->missing('project')
            ->missing('allowed_status_transitions')
        );
});

test('group leader, assignee, and assigned reviewer can view task detail with scoped transitions', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $assignee = User::factory()->create();
    $reviewer = User::factory()->create();

    $group = Group::create([
        'name' => 'Detail Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $assignee->id]);
    $group->memberships()->create(['user_id' => $reviewer->id]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Detail Project',
    ]);

    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'reviewer_user_id' => $reviewer->id,
        'title' => 'API Security Audit',
        'status' => Task::STATUS_TODO,
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->get(route('groups.tasks.show', [$group, $task]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->where('task.public_id', $task->public_id)
            ->where('task.title', 'API Security Audit')
            ->where('allowed_status_transitions', [Task::STATUS_IN_PROGRESS, Task::STATUS_FOR_REVIEW])
            ->has('can_review')
            ->has('is_read_only_viewer')
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions')
            ->has('feedback')
            ->has('extension_requests')
            ->has('clarifications')
        );

    $this->actingAs($reviewer)
        ->get(route('groups.tasks.show', [$group, $task]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->where('task.public_id', $task->public_id)
            ->where('allowed_status_transitions', [])
            ->has('can_review')
            ->has('is_read_only_viewer')
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions')
            ->has('feedback')
            ->has('extension_requests')
            ->has('clarifications')
        );

    $this->actingAs($leader)
        ->get(route('groups.tasks.show', [$group, $task]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->where('task.public_id', $task->public_id)
            ->where('allowed_status_transitions', [])
            ->has('can_review')
            ->has('is_read_only_viewer')
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions')
            ->has('feedback')
            ->has('extension_requests')
            ->has('clarifications')
        );
});

test('assignee can transition own task through todo to in_progress to for_review but cannot self-complete', function () {
    $leader = User::factory()->create();
    $assignee = User::factory()->create();
    $group = Group::create([
        'name' => 'Workflow Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $assignee->id]);
    $project = $group->projects()->create(['created_by' => $leader->id, 'title' => 'P1']);
    $task = $project->tasks()->create(['created_by' => $leader->id, 'title' => 'Build feature']);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_COMPLETED])
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($task->fresh()->status)->toBe(Task::STATUS_TODO);

    $this->actingAs($assignee)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_IN_PROGRESS])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($task->fresh()->status)->toBe(Task::STATUS_IN_PROGRESS);

    $this->actingAs($assignee)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_FOR_REVIEW])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($task->fresh()->status)->toBe(Task::STATUS_FOR_REVIEW);

    $this->actingAs($assignee)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_COMPLETED])
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($task->fresh()->status)->toBe(Task::STATUS_FOR_REVIEW);
});

test('assignee can transition directly from todo to for_review', function () {
    $leader = User::factory()->create();
    $assignee = User::factory()->create();
    $group = Group::create([
        'name' => 'Shortcut Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $assignee->id]);
    $project = $group->projects()->create(['created_by' => $leader->id, 'title' => 'P1']);
    $task = $project->tasks()->create(['created_by' => $leader->id, 'title' => 'Quick fix']);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($assignee)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_FOR_REVIEW])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($task->fresh()->status)->toBe(Task::STATUS_FOR_REVIEW);
});

test('assigned reviewer and group leader can approve or request changes from for_review, while reopen is rejected', function () {
    $leader = User::factory()->create();
    $assignee = User::factory()->create();
    $reviewer = User::factory()->create();
    $group = Group::create([
        'name' => 'Review Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $assignee->id]);
    $group->memberships()->create(['user_id' => $reviewer->id]);
    $project = $group->projects()->create(['created_by' => $leader->id, 'title' => 'P1']);
    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'reviewer_user_id' => $reviewer->id,
        'title' => 'Reviewed task',
        'status' => Task::STATUS_FOR_REVIEW,
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    $this->actingAs($reviewer)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_IN_PROGRESS])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($task->fresh()->status)->toBe(Task::STATUS_IN_PROGRESS);

    $this->actingAs($assignee)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_FOR_REVIEW])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($leader)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_COMPLETED])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($task->fresh()->status)->toBe(Task::STATUS_COMPLETED);

    $this->actingAs($leader)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => Task::STATUS_IN_PROGRESS])
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
});

test('group leader can self-approve only when no assigned reviewer is set', function () {
    $leader = User::factory()->create();
    $reviewer = User::factory()->create();
    $group = Group::create([
        'name' => 'Self Approval Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $reviewer->id]);
    $project = $group->projects()->create(['created_by' => $leader->id, 'title' => 'P1']);

    $withoutReviewer = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Leader task without reviewer',
        'status' => Task::STATUS_FOR_REVIEW,
    ]);
    $withoutReviewer->assignment()->create(['user_id' => $leader->id]);

    $this->actingAs($leader)
        ->patch(route('groups.tasks.status.update', [$group, $withoutReviewer]), ['status' => Task::STATUS_COMPLETED])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($withoutReviewer->fresh()->status)->toBe(Task::STATUS_COMPLETED);

    $withReviewer = $project->tasks()->create([
        'created_by' => $leader->id,
        'reviewer_user_id' => $reviewer->id,
        'title' => 'Leader task with reviewer',
        'status' => Task::STATUS_FOR_REVIEW,
    ]);
    $withReviewer->assignment()->create(['user_id' => $leader->id]);

    $this->actingAs($leader)
        ->patch(route('groups.tasks.status.update', [$group, $withReviewer]), ['status' => Task::STATUS_COMPLETED])
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($withReviewer->fresh()->status)->toBe(Task::STATUS_FOR_REVIEW);

    $this->actingAs($reviewer)
        ->patch(route('groups.tasks.status.update', [$group, $withReviewer]), ['status' => Task::STATUS_COMPLETED])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($withReviewer->fresh()->status)->toBe(Task::STATUS_COMPLETED);
});

test('unauthorized active member gets 403 on status update even with invalid status payload', function () {
    $this->withoutVite();

    $leader = User::factory()->create();
    $owner = User::factory()->create();
    $peer = User::factory()->create();
    $group = Group::create([
        'name' => 'Auth Order Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $owner->id]);
    $group->memberships()->create(['user_id' => $peer->id]);
    $project = $group->projects()->create(['created_by' => $leader->id, 'title' => 'P1']);
    $task = $project->tasks()->create(['created_by' => $leader->id, 'title' => 'Owner task']);
    $task->assignment()->create(['user_id' => $owner->id]);

    $this->actingAs($peer)
        ->patch(route('groups.tasks.status.update', [$group, $task]), ['status' => 'not_a_real_status'])
        ->assertForbidden();
});
