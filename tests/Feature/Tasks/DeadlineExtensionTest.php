<?php

use App\Models\AccessRequest;
use App\Models\DeadlineExtensionRequest;
use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makeDeadlineExtensionFixture(array $taskAttributes = [], bool $withRole = false): array
{
    $groupLeader = User::factory()->create();
    $roleLeader = User::factory()->create();
    $otherRoleLeader = User::factory()->create();
    $assignee = User::factory()->create();
    $reviewer = User::factory()->create();
    $peer = User::factory()->create();
    $viewer = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Extension Test Group',
        'creator_user_id' => $groupLeader->id,
        'leader_user_id' => $groupLeader->id,
    ]);

    foreach ([$groupLeader, $roleLeader, $otherRoleLeader, $assignee, $reviewer, $peer, $viewer] as $member) {
        $group->memberships()->create(['user_id' => $member->id]);
    }

    $role = null;
    $otherRole = null;

    if ($withRole) {
        $role = $group->roles()->create([
            'name' => 'Backend',
            'leader_user_id' => $roleLeader->id,
        ]);
        $role->memberships()->create(['user_id' => $roleLeader->id]);
        $role->memberships()->create(['user_id' => $assignee->id]);

        $otherRole = $group->roles()->create([
            'name' => 'Frontend',
            'leader_user_id' => $otherRoleLeader->id,
        ]);
        $otherRole->memberships()->create(['user_id' => $otherRoleLeader->id]);
    }

    $project = $group->projects()->create([
        'created_by' => $groupLeader->id,
        'title' => 'Capstone Project',
    ]);

    $originalDueAt = now()->addDays(5)->startOfMinute();

    $task = $project->tasks()->create([
        'created_by' => $groupLeader->id,
        'role_id' => $role?->id,
        'title' => 'API Endpoint Task',
        'priority' => Task::PRIORITY_HIGH,
        'status' => Task::STATUS_IN_PROGRESS,
        'due_at' => $originalDueAt,
        ...$taskAttributes,
    ]);

    $task->assignment()->create(['user_id' => $assignee->id]);

    AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $viewer->id,
        'task_id' => $task->id,
        'status' => AccessRequest::STATUS_APPROVED,
        'decided_by' => $groupLeader->id,
        'decided_at' => now(),
    ]);

    return compact(
        'groupLeader',
        'roleLeader',
        'otherRoleLeader',
        'assignee',
        'reviewer',
        'peer',
        'viewer',
        'outsider',
        'group',
        'role',
        'otherRole',
        'project',
        'task',
        'originalDueAt',
    );
}

test('assignee can create a pending deadline extension request without modifying due date', function () {
    $fixture = makeDeadlineExtensionFixture();
    $proposedDueAt = now()->addDays(10)->startOfMinute();

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.extensions.store', [$fixture['group'], $fixture['task']]), [
            'proposed_due_at' => $proposedDueAt->toIso8601String(),
            'reason' => 'Waiting for third-party API sandbox credentials.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Deadline extension request submitted.');

    $extension = DeadlineExtensionRequest::firstOrFail();

    expect($extension->task_id)->toBe($fixture['task']->id)
        ->and($extension->user_id)->toBe($fixture['assignee']->id)
        ->and($extension->proposed_due_at->equalTo($proposedDueAt))->toBeTrue()
        ->and($extension->reason)->toBe('Waiting for third-party API sandbox credentials.')
        ->and($extension->status)->toBe(DeadlineExtensionRequest::STATUS_PENDING)
        ->and($extension->decided_by)->toBeNull()
        ->and($extension->decided_at)->toBeNull();

    expect($fixture['task']->fresh()->due_at->equalTo($fixture['originalDueAt']))->toBeTrue();
});

test('request validation requires future proposed_due_at and reason', function () {
    $fixture = makeDeadlineExtensionFixture();

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.extensions.store', [$fixture['group'], $fixture['task']]), [
            'proposed_due_at' => '',
            'reason' => '',
        ])
        ->assertSessionHasErrors(['proposed_due_at', 'reason']);

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.extensions.store', [$fixture['group'], $fixture['task']]), [
            'proposed_due_at' => now()->subDay()->toIso8601String(),
            'reason' => 'Past date should fail validation.',
        ])
        ->assertSessionHasErrors(['proposed_due_at']);

    expect(DeadlineExtensionRequest::count())->toBe(0);
});

test('only task assignee can request a deadline extension', function () {
    $fixture = makeDeadlineExtensionFixture([
        'reviewer_user_id' => null,
    ], withRole: true);

    $fixture['task']->update(['reviewer_user_id' => $fixture['reviewer']->id]);
    $payload = [
        'proposed_due_at' => now()->addDays(10)->toIso8601String(),
        'reason' => 'Need more time.',
    ];

    foreach (['groupLeader', 'roleLeader', 'otherRoleLeader', 'reviewer', 'peer', 'viewer'] as $actorKey) {
        $this->actingAs($fixture[$actorKey])
            ->post(route('groups.tasks.extensions.store', [$fixture['group'], $fixture['task']]), $payload)
            ->assertForbidden();
    }

    $this->actingAs($fixture['outsider'])
        ->post(route('groups.tasks.extensions.store', [$fixture['group'], $fixture['task']]), $payload)
        ->assertNotFound();

    expect(DeadlineExtensionRequest::count())->toBe(0);
});

test('guests are redirected when requesting or deciding a deadline extension', function () {
    $fixture = makeDeadlineExtensionFixture();
    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => now()->addDays(10),
        'reason' => 'Need more time.',
    ]);

    $this->post(route('groups.tasks.extensions.store', [$fixture['group'], $fixture['task']]), [
        'proposed_due_at' => now()->addDays(10)->toIso8601String(),
        'reason' => 'Need more time.',
    ])->assertRedirect(route('login'));

    $this->post(route('groups.extensions.decide', [$fixture['group'], $extension]), [
        'status' => DeadlineExtensionRequest::STATUS_APPROVED,
    ])->assertRedirect(route('login'));
});

test('cannot request deadline extension on a completed task', function () {
    $fixture = makeDeadlineExtensionFixture(['status' => Task::STATUS_COMPLETED]);

    $this->actingAs($fixture['assignee'])
        ->post(route('groups.tasks.extensions.store', [$fixture['group'], $fixture['task']]), [
            'proposed_due_at' => now()->addDays(10)->toIso8601String(),
            'reason' => 'Should be rejected for completed task.',
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'Deadline extensions cannot be requested for completed tasks.');

    expect(DeadlineExtensionRequest::count())->toBe(0);
});

test('group leader approval updates task due date atomically', function () {
    $fixture = makeDeadlineExtensionFixture();
    $proposedDueAt = now()->addDays(12)->startOfMinute();

    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => $proposedDueAt,
        'reason' => 'Blocked on lab hardware access.',
    ]);

    $this->actingAs($fixture['groupLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $extension]), [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Deadline extension request approved.');

    $extension->refresh();
    $task = $fixture['task']->fresh();

    expect($extension->status)->toBe(DeadlineExtensionRequest::STATUS_APPROVED)
        ->and($extension->decided_by)->toBe($fixture['groupLeader']->id)
        ->and($extension->decided_at)->not->toBeNull()
        ->and($task->due_at->equalTo($proposedDueAt))->toBeTrue();
});

test('group leader rejection preserves original task due date', function () {
    $fixture = makeDeadlineExtensionFixture();
    $proposedDueAt = now()->addDays(12)->startOfMinute();

    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => $proposedDueAt,
        'reason' => 'Need extra days.',
    ]);

    $this->actingAs($fixture['groupLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $extension]), [
            'status' => DeadlineExtensionRequest::STATUS_REJECTED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Deadline extension request rejected.');

    $extension->refresh();
    $task = $fixture['task']->fresh();

    expect($extension->status)->toBe(DeadlineExtensionRequest::STATUS_REJECTED)
        ->and($extension->decided_by)->toBe($fixture['groupLeader']->id)
        ->and($extension->decided_at)->not->toBeNull()
        ->and($task->due_at->equalTo($fixture['originalDueAt']))->toBeTrue();
});

test('role leader can approve and reject extensions for tasks in their role', function () {
    $fixture = makeDeadlineExtensionFixture(withRole: true);
    $proposedDueAt = now()->addDays(9)->startOfMinute();

    $approveExtension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => $proposedDueAt,
        'reason' => 'Database migration complexity.',
    ]);

    $this->actingAs($fixture['roleLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $approveExtension]), [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Deadline extension request approved.');

    expect($approveExtension->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_APPROVED)
        ->and($approveExtension->fresh()->decided_by)->toBe($fixture['roleLeader']->id)
        ->and($fixture['task']->fresh()->due_at->equalTo($proposedDueAt))->toBeTrue();

    $rejectExtension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => now()->addDays(20)->startOfMinute(),
        'reason' => 'Requesting another week.',
    ]);

    $this->actingAs($fixture['roleLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $rejectExtension]), [
            'status' => DeadlineExtensionRequest::STATUS_REJECTED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Deadline extension request rejected.');

    expect($rejectExtension->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_REJECTED)
        ->and($fixture['task']->fresh()->due_at->equalTo($proposedDueAt))->toBeTrue();
});

test('role leader cannot decide extension on their own assigned task', function () {
    $fixture = makeDeadlineExtensionFixture(withRole: true);
    $fixture['task']->assignment()->update(['user_id' => $fixture['roleLeader']->id]);

    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['roleLeader']->id,
        'proposed_due_at' => now()->addDays(15)->startOfMinute(),
        'reason' => 'My own task needs more time.',
    ]);

    $this->actingAs($fixture['roleLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $extension]), [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
        ])
        ->assertForbidden();

    expect($extension->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_PENDING)
        ->and($fixture['task']->fresh()->due_at->equalTo($fixture['originalDueAt']))->toBeTrue();
});

test('group leader can decide their own task extension only when no reviewer is set', function () {
    $fixture = makeDeadlineExtensionFixture();
    $fixture['task']->assignment()->update(['user_id' => $fixture['groupLeader']->id]);

    $proposedDueAt = now()->addDays(14)->startOfMinute();
    $extensionWithoutReviewer = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['groupLeader']->id,
        'proposed_due_at' => $proposedDueAt,
        'reason' => 'No reviewer assigned.',
    ]);

    $this->actingAs($fixture['groupLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $extensionWithoutReviewer]), [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Deadline extension request approved.');

    expect($extensionWithoutReviewer->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_APPROVED)
        ->and($fixture['task']->fresh()->due_at->equalTo($proposedDueAt))->toBeTrue();

    $fixture['task']->update(['reviewer_user_id' => $fixture['reviewer']->id]);
    $extensionWithReviewer = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['groupLeader']->id,
        'proposed_due_at' => now()->addDays(21)->startOfMinute(),
        'reason' => 'Reviewer is assigned.',
    ]);

    $this->actingAs($fixture['groupLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $extensionWithReviewer]), [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
        ])
        ->assertForbidden();

    expect($extensionWithReviewer->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_PENDING)
        ->and($fixture['task']->fresh()->due_at->equalTo($proposedDueAt))->toBeTrue();
});

test('reviewer, assignee, other role leader, peer, and viewer cannot decide extensions', function () {
    $fixture = makeDeadlineExtensionFixture(withRole: true);
    $fixture['task']->update(['reviewer_user_id' => $fixture['reviewer']->id]);

    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => now()->addDays(11)->startOfMinute(),
        'reason' => 'Need extra time.',
    ]);

    foreach (['reviewer', 'assignee', 'otherRoleLeader', 'peer', 'viewer'] as $actorKey) {
        $this->actingAs($fixture[$actorKey])
            ->post(route('groups.extensions.decide', [$fixture['group'], $extension]), [
                'status' => DeadlineExtensionRequest::STATUS_APPROVED,
            ])
            ->assertForbidden();
    }

    expect($extension->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_PENDING)
        ->and($fixture['task']->fresh()->due_at->equalTo($fixture['originalDueAt']))->toBeTrue();
});

test('cross-group extension decision returns 404 without leaking existence', function () {
    $fixture = makeDeadlineExtensionFixture();
    $otherGroup = Group::create([
        'name' => 'Another Group',
        'creator_user_id' => $fixture['groupLeader']->id,
        'leader_user_id' => $fixture['groupLeader']->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $fixture['groupLeader']->id]);

    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => now()->addDays(11)->startOfMinute(),
        'reason' => 'Need extra time.',
    ]);

    $this->actingAs($fixture['groupLeader'])
        ->post(route('groups.extensions.decide', [$otherGroup, $extension]), [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
        ])
        ->assertNotFound();

    expect($extension->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_PENDING);
});

test('already decided extension request cannot be decided again', function () {
    $fixture = makeDeadlineExtensionFixture();
    $proposedDueAt = now()->addDays(10)->startOfMinute();

    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => $proposedDueAt,
        'reason' => 'Initial request.',
    ]);

    $this->actingAs($fixture['groupLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $extension]), [
            'status' => DeadlineExtensionRequest::STATUS_REJECTED,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Deadline extension request rejected.');

    $this->actingAs($fixture['groupLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $extension]), [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'Only pending deadline extension requests can be decided.');

    expect($extension->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_REJECTED)
        ->and($fixture['task']->fresh()->due_at->equalTo($fixture['originalDueAt']))->toBeTrue();
});

test('invalid decision status fails validation', function () {
    $fixture = makeDeadlineExtensionFixture();

    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => now()->addDays(10)->startOfMinute(),
        'reason' => 'Initial request.',
    ]);

    $this->actingAs($fixture['groupLeader'])
        ->post(route('groups.extensions.decide', [$fixture['group'], $extension]), [
            'status' => 'pending',
        ])
        ->assertSessionHasErrors(['status']);

    expect($extension->fresh()->status)->toBe(DeadlineExtensionRequest::STATUS_PENDING);
});

test('database check constraint rejects invalid deadline extension status', function () {
    $fixture = makeDeadlineExtensionFixture();

    expect(fn () => DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => now()->addDays(10),
        'reason' => 'Testing check constraint.',
        'status' => 'denied',
    ]))->toThrow(QueryException::class);
});

test('task detail page exposes extension_requests to authorized viewers', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $fixture = makeDeadlineExtensionFixture();
    $proposedDueAt = now()->addDays(10)->startOfMinute();

    $extension = DeadlineExtensionRequest::create([
        'task_id' => $fixture['task']->id,
        'user_id' => $fixture['assignee']->id,
        'proposed_due_at' => $proposedDueAt,
        'reason' => 'Need extra review cycle.',
    ]);

    $this->actingAs($fixture['groupLeader'])
        ->get(route('groups.tasks.show', [$fixture['group'], $fixture['task']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show')
            ->has('group')
            ->has('project')
            ->has('task')
            ->has('allowed_status_transitions')
            ->has('can_review')
            ->has('is_read_only_viewer')
            ->has('can_ask_clarification')
            ->has('can_answer_clarification')
            ->has('submissions')
            ->has('feedback')
            ->has('extension_requests', 1)
            ->where('extension_requests.0.id', $extension->id)
            ->where('extension_requests.0.reason', 'Need extra review cycle.')
            ->where('extension_requests.0.status', DeadlineExtensionRequest::STATUS_PENDING)
            ->where('extension_requests.0.requester.id', $fixture['assignee']->id)
            ->where('extension_requests.0.decider', null)
            ->has('clarifications')
        );
});
