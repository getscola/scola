<?php

use App\Actions\Tasks\AnswerTaskClarificationAction;
use App\Actions\Tasks\CreateTaskClarificationAction;
use App\Exceptions\Tasks\TaskActionException;
use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\Task;
use App\Models\TaskClarificationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makeClarificationFixture(bool $withRole = true, bool $withReviewer = true): array
{
    $leader = User::factory()->create();
    $roleLeader = User::factory()->create();
    $otherRoleLeader = User::factory()->create();
    $assignee = User::factory()->create();
    $reviewer = User::factory()->create();
    $peer = User::factory()->create();
    $viewer = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Clarification Test Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    foreach ([$leader, $roleLeader, $otherRoleLeader, $assignee, $reviewer, $peer, $viewer] as $member) {
        $group->memberships()->create(['user_id' => $member->id]);
    }

    $role = null;
    $otherRole = null;
    if ($withRole) {
        $role = $group->roles()->create([
            'name' => 'Backend',
            'leader_user_id' => $roleLeader->id,
        ]);
        $role->members()->attach([$roleLeader->id, $assignee->id]);

        $otherRole = $group->roles()->create([
            'name' => 'Frontend',
            'leader_user_id' => $otherRoleLeader->id,
        ]);
        $otherRole->members()->attach([$otherRoleLeader->id]);
    }

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Clarification Project',
    ]);

    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'role_id' => $role?->id,
        'reviewer_user_id' => $withReviewer ? $reviewer->id : null,
        'title' => 'API Schema Task',
        'status' => Task::STATUS_IN_PROGRESS,
    ]);
    $task->assignment()->create(['user_id' => $assignee->id]);

    AccessRequest::create([
        'group_id' => $group->id,
        'requester_id' => $viewer->id,
        'task_id' => $task->id,
        'status' => AccessRequest::STATUS_APPROVED,
        'decided_by' => $leader->id,
        'decided_at' => now(),
    ]);

    return compact(
        'leader',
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
    );
}

test('task assignee can post a clarification question', function () {
    $fx = makeClarificationFixture();

    $this->actingAs($fx['assignee'])
        ->post(route('groups.tasks.clarifications.store', [$fx['group'], $fx['task']]), [
            'question' => '  Should the endpoint return ISO timestamps?  ',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Clarification question posted.');

    $clarification = TaskClarificationRequest::firstOrFail();

    expect($clarification->task_id)->toBe($fx['task']->id)
        ->and($clarification->user_id)->toBe($fx['assignee']->id)
        ->and($clarification->question)->toBe('Should the endpoint return ISO timestamps?')
        ->and($clarification->answer)->toBeNull()
        ->and($clarification->answered_by)->toBeNull()
        ->and($clarification->answered_at)->toBeNull()
        ->and($clarification->isAnswered())->toBeFalse();
});

test('non-assignees cannot post clarification questions', function () {
    $fx = makeClarificationFixture();

    foreach (['leader', 'roleLeader', 'otherRoleLeader', 'reviewer', 'peer', 'viewer'] as $actorKey) {
        $this->actingAs($fx[$actorKey])
            ->post(route('groups.tasks.clarifications.store', [$fx['group'], $fx['task']]), [
                'question' => 'Unauthorized question',
            ])
            ->assertForbidden();
    }

    expect(TaskClarificationRequest::count())->toBe(0);
});

test('guests redirect and outsiders or cross-group requests get 404 when posting questions', function () {
    $fx = makeClarificationFixture();

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $fx['outsider']->id,
        'leader_user_id' => $fx['outsider']->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $fx['outsider']->id]);

    $this->post(route('groups.tasks.clarifications.store', [$fx['group'], $fx['task']]), [
        'question' => 'Guest question',
    ])->assertRedirect(route('login'));

    $this->actingAs($fx['outsider'])
        ->post(route('groups.tasks.clarifications.store', [$fx['group'], $fx['task']]), [
            'question' => 'Outsider question',
        ])
        ->assertNotFound();

    $this->actingAs($fx['outsider'])
        ->post(route('groups.tasks.clarifications.store', [$otherGroup, $fx['task']]), [
            'question' => 'Cross-group question',
        ])
        ->assertNotFound();

    expect(TaskClarificationRequest::count())->toBe(0);
});

test('question validation rejects empty or oversized input', function () {
    $fx = makeClarificationFixture();

    $this->actingAs($fx['assignee'])
        ->post(route('groups.tasks.clarifications.store', [$fx['group'], $fx['task']]), [
            'question' => '   ',
        ])
        ->assertSessionHasErrors('question');

    $this->actingAs($fx['assignee'])
        ->post(route('groups.tasks.clarifications.store', [$fx['group'], $fx['task']]), [
            'question' => str_repeat('a', 5001),
        ])
        ->assertSessionHasErrors('question');
});

test('group leader can answer a clarification question', function () {
    $fx = makeClarificationFixture();

    $clarification = TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['assignee']->id,
        'question' => 'Do we include pagination?',
    ]);

    $this->actingAs($fx['leader'])
        ->post(route('groups.clarifications.answer', [$fx['group'], $clarification]), [
            'answer' => '  Yes, use cursor pagination.  ',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Clarification answer posted.');

    $clarification->refresh();

    expect($clarification->answer)->toBe('Yes, use cursor pagination.')
        ->and($clarification->answered_by)->toBe($fx['leader']->id)
        ->and($clarification->answered_at)->not->toBeNull()
        ->and($clarification->isAnswered())->toBeTrue();
});

test('task role leader can answer a clarification question on their role task', function () {
    $fx = makeClarificationFixture(withRole: true);

    $clarification = TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['assignee']->id,
        'question' => 'Which HTTP status code for validation errors?',
    ]);

    $this->actingAs($fx['roleLeader'])
        ->post(route('groups.clarifications.answer', [$fx['group'], $clarification]), [
            'answer' => 'Return 422 Unprocessable Entity.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Clarification answer posted.');

    $clarification->refresh();

    expect($clarification->answer)->toBe('Return 422 Unprocessable Entity.')
        ->and($clarification->answered_by)->toBe($fx['roleLeader']->id)
        ->and($clarification->answered_at)->not->toBeNull();
});

test('role leader cannot answer clarifications on their own assigned task', function () {
    $fx = makeClarificationFixture(withRole: true, withReviewer: false);
    $fx['task']->assignment()->update(['user_id' => $fx['roleLeader']->id]);

    $clarification = TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['roleLeader']->id,
        'question' => 'Can I self-answer this?',
    ]);

    $this->actingAs($fx['roleLeader'])
        ->post(route('groups.clarifications.answer', [$fx['group'], $clarification]), [
            'answer' => 'Yes I can.',
        ])
        ->assertForbidden();

    expect($clarification->refresh()->isAnswered())->toBeFalse();
});

test('group leader cannot answer own assigned task when reviewer is set, but can when no reviewer is set', function () {
    $fxWithReviewer = makeClarificationFixture(withRole: false, withReviewer: true);
    $fxWithReviewer['task']->assignment()->update(['user_id' => $fxWithReviewer['leader']->id]);

    $clarificationBlocked = TaskClarificationRequest::create([
        'task_id' => $fxWithReviewer['task']->id,
        'user_id' => $fxWithReviewer['leader']->id,
        'question' => 'Should I clarify my own task with a reviewer?',
    ]);

    $this->actingAs($fxWithReviewer['leader'])
        ->post(route('groups.clarifications.answer', [$fxWithReviewer['group'], $clarificationBlocked]), [
            'answer' => 'Self-answer attempt.',
        ])
        ->assertForbidden();

    expect($clarificationBlocked->refresh()->isAnswered())->toBeFalse();

    $fxNoReviewer = makeClarificationFixture(withRole: false, withReviewer: false);
    $fxNoReviewer['task']->assignment()->update(['user_id' => $fxNoReviewer['leader']->id]);

    $clarificationAllowed = TaskClarificationRequest::create([
        'task_id' => $fxNoReviewer['task']->id,
        'user_id' => $fxNoReviewer['leader']->id,
        'question' => 'Should I document the assumptions here?',
    ]);

    $this->actingAs($fxNoReviewer['leader'])
        ->post(route('groups.clarifications.answer', [$fxNoReviewer['group'], $clarificationAllowed]), [
            'answer' => 'Yes, document them directly.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Clarification answer posted.');

    expect($clarificationAllowed->refresh()->isAnswered())->toBeTrue();
});

test('unauthorized roles cannot answer clarification questions', function () {
    $fx = makeClarificationFixture(withRole: true, withReviewer: true);

    $clarification = TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['assignee']->id,
        'question' => 'What is the target latency?',
    ]);

    foreach (['otherRoleLeader', 'reviewer', 'assignee', 'peer', 'viewer'] as $actorKey) {
        $this->actingAs($fx[$actorKey])
            ->post(route('groups.clarifications.answer', [$fx['group'], $clarification]), [
                'answer' => 'Unauthorized answer.',
            ])
            ->assertForbidden();
    }

    expect($clarification->refresh()->isAnswered())->toBeFalse();
});

test('cross-group clarification answer returns 404 for anti-enumeration', function () {
    $fx = makeClarificationFixture();

    $clarification = TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['assignee']->id,
        'question' => 'Private task question',
    ]);

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $fx['outsider']->id,
        'leader_user_id' => $fx['outsider']->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $fx['outsider']->id]);

    $this->actingAs($fx['outsider'])
        ->post(route('groups.clarifications.answer', [$otherGroup, $clarification]), [
            'answer' => 'Attempted cross-group reply.',
        ])
        ->assertNotFound();

    expect($clarification->refresh()->isAnswered())->toBeFalse();
});

test('answered clarification cannot be answered a second time', function () {
    $fx = makeClarificationFixture();

    $clarification = TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['assignee']->id,
        'question' => 'Final format?',
        'answer' => 'PDF only.',
        'answered_by' => $fx['leader']->id,
        'answered_at' => now(),
    ]);

    $this->actingAs($fx['leader'])
        ->post(route('groups.clarifications.answer', [$fx['group'], $clarification]), [
            'answer' => 'Actually Word too.',
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'This clarification question has already been answered.');

    expect($clarification->refresh()->answer)->toBe('PDF only.');
});

test('answer validation rejects empty or oversized input', function () {
    $fx = makeClarificationFixture();

    $clarification = TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['assignee']->id,
        'question' => 'Question?',
    ]);

    $this->actingAs($fx['leader'])
        ->post(route('groups.clarifications.answer', [$fx['group'], $clarification]), [
            'answer' => '   ',
        ])
        ->assertSessionHasErrors('answer');

    $this->actingAs($fx['leader'])
        ->post(route('groups.clarifications.answer', [$fx['group'], $clarification]), [
            'answer' => str_repeat('a', 5001),
        ])
        ->assertSessionHasErrors('answer');
});

test('task detail view exposes clarification thread and action flags', function () {
    $fx = makeClarificationFixture();

    TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['assignee']->id,
        'question' => 'Need sample payload.',
        'answer' => 'Attached in project notes.',
        'answered_by' => $fx['roleLeader']->id,
        'answered_at' => now(),
    ]);

    $this->actingAs($fx['assignee'])
        ->get(route('groups.tasks.show', [$fx['group'], $fx['task']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show', false)
            ->has('group')
            ->has('project')
            ->has('task')
            ->has('allowed_status_transitions')
            ->has('can_review')
            ->has('is_read_only_viewer')
            ->where('can_ask_clarification', true)
            ->where('can_answer_clarification', false)
            ->has('submissions')
            ->has('feedback')
            ->has('extension_requests')
            ->has('clarifications', 1)
            ->where('clarifications.0.question', 'Need sample payload.')
            ->where('clarifications.0.answer', 'Attached in project notes.')
            ->where('clarifications.0.requester.id', $fx['assignee']->id)
            ->where('clarifications.0.answered_by.id', $fx['roleLeader']->id));

    $this->actingAs($fx['roleLeader'])
        ->get(route('groups.tasks.show', [$fx['group'], $fx['task']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show', false)
            ->where('can_ask_clarification', false)
            ->where('can_answer_clarification', true));

    $this->actingAs($fx['viewer'])
        ->get(route('groups.tasks.show', [$fx['group'], $fx['task']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show', false)
            ->where('is_read_only_viewer', true)
            ->where('can_ask_clarification', false)
            ->where('can_answer_clarification', false));
});

test('archived group blocks creating and answering clarifications', function () {
    $fx = makeClarificationFixture();
    $clarification = TaskClarificationRequest::create([
        'task_id' => $fx['task']->id,
        'user_id' => $fx['assignee']->id,
        'question' => 'Question before archive',
    ]);

    $fx['group']->update(['archived_at' => now()]);

    expect(fn () => app(CreateTaskClarificationAction::class)->execute(
        $fx['group'],
        $fx['task'],
        $fx['assignee'],
        'New question',
    ))->toThrow(TaskActionException::class);

    expect(fn () => app(AnswerTaskClarificationAction::class)->execute(
        $fx['group'],
        $clarification,
        $fx['leader'],
        'New answer',
    ))->toThrow(TaskActionException::class);
});
