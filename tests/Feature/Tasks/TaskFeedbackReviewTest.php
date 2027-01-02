<?php

use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\TaskFeedback;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeReviewFixture(array $taskAttributes = [], ?User $assignee = null, ?User $reviewer = null, ?GroupRole $role = null): array
{
    $leader = User::factory()->create();
    $roleLeader = User::factory()->create();
    $member = User::factory()->create();
    $peer = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Review Test Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $roleLeader->id]);
    $group->memberships()->create(['user_id' => $member->id]);
    $group->memberships()->create(['user_id' => $peer->id]);

    $createdRole = $role ?? $group->roles()->create([
        'name' => 'Backend',
        'leader_user_id' => $roleLeader->id,
    ]);
    $createdRole->memberships()->firstOrCreate(['user_id' => $roleLeader->id]);
    $createdRole->memberships()->firstOrCreate(['user_id' => $member->id]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Review Capstone',
    ]);

    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'role_id' => $createdRole->id,
        'reviewer_user_id' => $reviewer?->id,
        'title' => 'Implement Auth API',
        'status' => Task::STATUS_FOR_REVIEW,
        ...$taskAttributes,
    ]);

    $targetAssignee = $assignee ?? $member;
    $task->assignment()->create(['user_id' => $targetAssignee->id]);

    return [
        'leader' => $leader,
        'roleLeader' => $roleLeader,
        'member' => $member,
        'peer' => $peer,
        'outsider' => $outsider,
        'group' => $group,
        'role' => $createdRole,
        'project' => $project,
        'task' => $task,
    ];
}

test('guests, non-members, and cross-group links cannot submit task feedback', function () {
    $this->withoutVite();

    $fixture = makeReviewFixture();
    $group = $fixture['group'];
    $task = $fixture['task'];

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $fixture['leader']->id,
        'leader_user_id' => $fixture['leader']->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $fixture['leader']->id]);

    $payload = [
        'action_type' => TaskFeedback::ACTION_APPROVE,
        'body' => 'Looks good.',
    ];

    $this->post(route('groups.tasks.feedback.store', [$group, $task]), $payload)
        ->assertRedirect(route('login'));

    $this->actingAs($fixture['outsider'])
        ->post(route('groups.tasks.feedback.store', [$group, $task]), $payload)
        ->assertNotFound();

    $this->actingAs($fixture['leader'])
        ->post(route('groups.tasks.feedback.store', [$otherGroup, $task]), $payload)
        ->assertNotFound();

    expect(TaskFeedback::count())->toBe(0);
});

test('unauthorized active group members and read-only viewers get 403 even with invalid payload', function () {
    $this->withoutVite();

    $fixture = makeReviewFixture();
    $group = $fixture['group'];
    $task = $fixture['task'];

    AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $fixture['peer']->id,
        'task_id' => $task->id,
        'status' => AccessRequest::STATUS_APPROVED,
        'decided_by' => $fixture['leader']->id,
        'decided_at' => now(),
    ]);

    foreach ([$fixture['member'], $fixture['peer']] as $unauthorized) {
        $this->actingAs($unauthorized)
            ->post(route('groups.tasks.feedback.store', [$group, $task]), [
                'action_type' => 'invalid_action',
                'body' => '',
            ])
            ->assertForbidden();
    }

    expect($task->fresh()->status)->toBe(Task::STATUS_FOR_REVIEW);
    expect(TaskFeedback::count())->toBe(0);
});

test('group leader, task role leader, and assigned reviewer can approve or request changes from for_review with notes', function () {
    $reviewer = User::factory()->create();
    $fixture = makeReviewFixture(reviewer: $reviewer);
    $fixture['group']->memberships()->create(['user_id' => $reviewer->id]);
    $group = $fixture['group'];
    $task = $fixture['task'];

    $this->actingAs($reviewer)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_REQUEST_CHANGES,
            'body' => 'Please handle empty input edge case.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($task->fresh()->status)->toBe(Task::STATUS_IN_PROGRESS);
    $this->assertDatabaseHas('task_feedback', [
        'task_id' => $task->id,
        'user_id' => $reviewer->id,
        'action_type' => TaskFeedback::ACTION_REQUEST_CHANGES,
        'body' => 'Please handle empty input edge case.',
    ]);

    $task->refresh()->update(['status' => Task::STATUS_FOR_REVIEW]);

    $this->actingAs($fixture['roleLeader'])
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_APPROVE,
            'body' => 'Role leader verified changes.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
    $this->assertDatabaseHas('task_feedback', [
        'task_id' => $task->id,
        'user_id' => $fixture['roleLeader']->id,
        'action_type' => TaskFeedback::ACTION_APPROVE,
        'body' => 'Role leader verified changes.',
    ]);

    $task->refresh()->update(['status' => Task::STATUS_FOR_REVIEW]);

    $this->actingAs($fixture['leader'])
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_APPROVE,
            'body' => 'Final leader approval.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
    expect(TaskFeedback::where('task_id', $task->id)->count())->toBe(3);
});

test('role leader cannot review or reopen their own assigned task', function () {
    $this->withoutVite();

    $fixture = makeReviewFixture();
    $roleLeader = $fixture['roleLeader'];
    $task = $fixture['task'];
    $task->assignment()->update(['user_id' => $roleLeader->id]);

    $this->actingAs($roleLeader)
        ->post(route('groups.tasks.feedback.store', [$fixture['group'], $task]), [
            'action_type' => TaskFeedback::ACTION_APPROVE,
            'body' => 'Approving my own work.',
        ])
        ->assertForbidden();

    $task->update(['status' => Task::STATUS_COMPLETED]);

    $this->actingAs($roleLeader)
        ->post(route('groups.tasks.feedback.store', [$fixture['group'], $task]), [
            'action_type' => TaskFeedback::ACTION_REOPEN,
            'body' => 'Reopening my own task.',
        ])
        ->assertForbidden();

    expect($task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
    expect(TaskFeedback::count())->toBe(0);
});

test('group leader can self-approve and reopen only when no assigned reviewer is set', function () {
    $this->withoutVite();

    $reviewer = User::factory()->create();
    $fixture = makeReviewFixture();
    $leader = $fixture['leader'];
    $group = $fixture['group'];
    $group->memberships()->create(['user_id' => $reviewer->id]);
    $task = $fixture['task'];
    $task->assignment()->update(['user_id' => $leader->id]);

    $this->actingAs($leader)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_APPROVE,
            'body' => 'Self-approved without assigned reviewer.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($task->fresh()->status)->toBe(Task::STATUS_COMPLETED);

    $this->actingAs($leader)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_REOPEN,
            'body' => 'Need to add one more test case.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($task->fresh()->status)->toBe(Task::STATUS_IN_PROGRESS);

    $task->refresh()->update([
        'reviewer_user_id' => $reviewer->id,
        'status' => Task::STATUS_FOR_REVIEW,
    ]);

    $this->actingAs($leader)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_APPROVE,
            'body' => 'Should be blocked when reviewer is assigned.',
        ])
        ->assertForbidden();
    expect($task->fresh()->status)->toBe(Task::STATUS_FOR_REVIEW);

    $this->actingAs($reviewer)
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_APPROVE,
            'body' => 'Assigned reviewer approves.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
});

test('reopening a completed task requires a non-empty written reason', function () {
    $fixture = makeReviewFixture(['status' => Task::STATUS_COMPLETED]);
    $group = $fixture['group'];
    $task = $fixture['task'];

    foreach (['', '   ', null] as $invalidReason) {
        $this->actingAs($fixture['leader'])
            ->post(route('groups.tasks.feedback.store', [$group, $task]), [
                'action_type' => TaskFeedback::ACTION_REOPEN,
                'body' => $invalidReason,
            ])
            ->assertSessionHasErrors('body');

        expect($task->fresh()->status)->toBe(Task::STATUS_COMPLETED);
    }

    expect(TaskFeedback::count())->toBe(0);

    $this->actingAs($fixture['leader'])
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_REOPEN,
            'body' => 'Regression found in staging verification.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($task->fresh()->status)->toBe(Task::STATUS_IN_PROGRESS);
    $this->assertDatabaseHas('task_feedback', [
        'task_id' => $task->id,
        'user_id' => $fixture['leader']->id,
        'action_type' => TaskFeedback::ACTION_REOPEN,
        'body' => 'Regression found in staging verification.',
    ]);
});

test('invalid status transitions via feedback actions return flash errors without creating feedback', function () {
    $fixture = makeReviewFixture(['status' => Task::STATUS_IN_PROGRESS]);
    $group = $fixture['group'];
    $task = $fixture['task'];

    foreach ([
        TaskFeedback::ACTION_APPROVE,
        TaskFeedback::ACTION_REQUEST_CHANGES,
        TaskFeedback::ACTION_REOPEN,
    ] as $actionType) {
        $this->actingAs($fixture['leader'])
            ->post(route('groups.tasks.feedback.store', [$group, $task]), [
                'action_type' => $actionType,
                'body' => 'Should fail based on current status.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    $this->actingAs($fixture['leader'])
        ->post(route('groups.tasks.feedback.store', [$group, $task]), [
            'action_type' => TaskFeedback::ACTION_NOTE,
            'body' => 'General note is allowed in any status.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(TaskFeedback::where('task_id', $task->id)->count())->toBe(1);
    expect($task->fresh()->status)->toBe(Task::STATUS_IN_PROGRESS);
});

test('task detail page includes feedback timeline and can_review flag', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $fixture = makeReviewFixture(['status' => Task::STATUS_FOR_REVIEW]);
    $group = $fixture['group'];
    $task = $fixture['task'];

    TaskFeedback::create([
        'task_id' => $task->id,
        'user_id' => $fixture['leader']->id,
        'action_type' => TaskFeedback::ACTION_NOTE,
        'body' => 'First review note.',
    ]);

    $this->actingAs($fixture['leader'])
        ->get(route('groups.tasks.show', [$group, $task]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->has('task')
            ->has('allowed_status_transitions')
            ->where('can_review', true)
            ->has('is_read_only_viewer')
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions')
            ->has('feedback', 1)
            ->where('feedback.0.action_type', TaskFeedback::ACTION_NOTE)
            ->where('feedback.0.body', 'First review note.')
            ->where('feedback.0.author.id', $fixture['leader']->id)
            ->has('extension_requests')
            ->has('clarifications')
        );

    $this->actingAs($fixture['member'])
        ->get(route('groups.tasks.show', [$group, $task]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->has('task')
            ->has('allowed_status_transitions')
            ->where('can_review', false)
            ->has('is_read_only_viewer')
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions')
            ->has('feedback', 1)
            ->has('extension_requests')
            ->has('clarifications')
        );
});

test('deleting a feedback author preserves the feedback record with null user_id', function () {
    $fixture = makeReviewFixture();
    $reviewer = User::factory()->create();
    $feedback = TaskFeedback::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $reviewer->id,
        'action_type' => TaskFeedback::ACTION_NOTE,
        'body' => 'Historical note preserved.',
    ]);

    $reviewer->delete();

    $fresh = $feedback->fresh();
    expect($fresh)->not->toBeNull();
    expect($fresh->user_id)->toBeNull();
    expect($fresh->body)->toBe('Historical note preserved.');
});

test('database constraints reject invalid action_type and empty body', function () {
    $fixture = makeReviewFixture();
    $taskId = $fixture['task']->id;

    expect(fn () => DB::table('task_feedback')->insert([
        'task_id' => $taskId,
        'user_id' => $fixture['leader']->id,
        'action_type' => 'bogus_action',
        'body' => 'Valid body',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('task_feedback')->insert([
        'task_id' => $taskId,
        'user_id' => $fixture['leader']->id,
        'action_type' => TaskFeedback::ACTION_REOPEN,
        'body' => '   ',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
