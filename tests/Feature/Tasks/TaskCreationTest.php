<?php

use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function setupTaskGroup(): array
{
    $leader = User::factory()->create();
    $memberA = User::factory()->create();
    $memberB = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Task Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $memberA->id]);
    $group->memberships()->create(['user_id' => $memberB->id]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Release 1',
    ]);

    return [$group, $project, $leader, $memberA, $memberB, $outsider];
}

test('group leader can create a task with single assignee and optional reviewer', function () {
    [$group, $project, $leader, $memberA, $memberB] = setupTaskGroup();

    $this->actingAs($leader)
        ->post(route('groups.tasks.store', $group), [
            'project_id' => $project->public_id,
            'title' => 'Implement Auth',
            'description' => 'Finish OAuth callback',
            'assignee_user_id' => $memberA->id,
            'reviewer_user_id' => $memberB->id,
            'priority' => Task::PRIORITY_HIGH,
            'due_at' => '2027-01-20 12:00:00',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $task = Task::firstOrFail();
    expect($task->title)->toBe('Implement Auth')
        ->and($task->reviewer_user_id)->toBe($memberB->id)
        ->and($task->assignee?->id)->toBe($memberA->id)
        ->and($task->priority)->toBe(Task::PRIORITY_HIGH)
        ->and($task->status)->toBe(Task::STATUS_TODO);
});

test('reviewer must be a different member than assignee', function () {
    [$group, $project, $leader, $memberA] = setupTaskGroup();

    $this->actingAs($leader)
        ->post(route('groups.tasks.store', $group), [
            'project_id' => $project->public_id,
            'title' => 'Self Review',
            'assignee_user_id' => $memberA->id,
            'reviewer_user_id' => $memberA->id,
            'priority' => Task::PRIORITY_MEDIUM,
        ])
        ->assertSessionHasErrors('reviewer_user_id');

    expect(Task::count())->toBe(0);
});

test('task creation rejects non-member assignee, non-member reviewer, archived project, and cross-group project', function () {
    [$group, $project, $leader, $memberA, $memberB, $outsider] = setupTaskGroup();

    $this->actingAs($leader)
        ->post(route('groups.tasks.store', $group), [
            'project_id' => $project->public_id,
            'title' => 'Outsider Assignee',
            'assignee_user_id' => $outsider->id,
            'priority' => Task::PRIORITY_LOW,
        ])
        ->assertSessionHas('error');

    $this->actingAs($leader)
        ->post(route('groups.tasks.store', $group), [
            'project_id' => $project->public_id,
            'title' => 'Outsider Reviewer',
            'assignee_user_id' => $memberA->id,
            'reviewer_user_id' => $outsider->id,
            'priority' => Task::PRIORITY_LOW,
        ])
        ->assertSessionHas('error');

    $otherGroup = Group::create([
        'name' => 'Other',
        'creator_user_id' => $outsider->id,
        'leader_user_id' => $outsider->id,
    ]);
    $otherProject = $otherGroup->projects()->create(['title' => 'Cross Group']);

    $this->actingAs($leader)
        ->post(route('groups.tasks.store', $group), [
            'project_id' => $otherProject->public_id,
            'title' => 'Cross Group Task',
            'assignee_user_id' => $memberA->id,
            'priority' => Task::PRIORITY_LOW,
        ])
        ->assertSessionHas('error');

    $project->update(['status' => Project::STATUS_ARCHIVED]);

    $this->actingAs($leader)
        ->post(route('groups.tasks.store', $group), [
            'project_id' => $project->public_id,
            'title' => 'Archived Task',
            'assignee_user_id' => $memberA->id,
            'priority' => Task::PRIORITY_LOW,
        ])
        ->assertSessionHas('error');

    expect(Task::count())->toBe(0);
});

test('regular group member cannot create tasks', function () {
    [$group, $project, $leader, $memberA, $memberB] = setupTaskGroup();

    $this->actingAs($memberA)
        ->post(route('groups.tasks.store', $group), [
            'project_id' => $project->public_id,
            'title' => 'Member Task',
            'assignee_user_id' => $memberB->id,
            'priority' => Task::PRIORITY_MEDIUM,
        ])
        ->assertForbidden();

    expect(Task::count())->toBe(0);
});
