<?php

use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('projects and tasks auto-generate ordered uuid public_ids and use them as route keys', function () {
    $user = User::factory()->create();
    $group = Group::create([
        'name' => 'Alpha Group',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);

    $project = Project::create([
        'group_id' => $group->id,
        'created_by' => $user->id,
        'title' => 'Thesis MVP',
    ]);

    $task = Task::create([
        'project_id' => $project->id,
        'created_by' => $user->id,
        'title' => 'Draft Chapter 1',
    ]);

    expect($project->public_id)->not->toBeEmpty()
        ->and($project->getRouteKeyName())->toBe('public_id')
        ->and($project->status)->toBe(Project::STATUS_ACTIVE)
        ->and($task->public_id)->not->toBeEmpty()
        ->and($task->getRouteKeyName())->toBe('public_id')
        ->and($task->priority)->toBe(Task::PRIORITY_MEDIUM)
        ->and($task->status)->toBe(Task::STATUS_TODO);
});

test('task_assignments enforces unique single assignee per task', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $group = Group::create([
        'name' => 'Beta Group',
        'creator_user_id' => $userA->id,
        'leader_user_id' => $userA->id,
    ]);
    $project = Project::create([
        'group_id' => $group->id,
        'title' => 'Sprint 1',
    ]);
    $task = Task::create([
        'project_id' => $project->id,
        'title' => 'Build API',
    ]);

    TaskAssignment::create([
        'task_id' => $task->id,
        'user_id' => $userA->id,
    ]);

    expect(fn () => TaskAssignment::create([
        'task_id' => $task->id,
        'user_id' => $userB->id,
    ]))->toThrow(QueryException::class);
});

test('database check constraint rejects invalid project status', function () {
    $user = User::factory()->create();
    $group = Group::create([
        'name' => 'Gamma Group',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);

    expect(fn () => Project::create([
        'group_id' => $group->id,
        'title' => 'Bad Project',
        'status' => 'deleted',
    ]))->toThrow(QueryException::class);
});

test('database check constraint rejects invalid task priority', function () {
    $user = User::factory()->create();
    $group = Group::create([
        'name' => 'Gamma Group',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);
    $project = Project::create([
        'group_id' => $group->id,
        'title' => 'Valid Project',
    ]);

    expect(fn () => Task::create([
        'project_id' => $project->id,
        'title' => 'Bad Priority',
        'priority' => 'critical',
    ]))->toThrow(QueryException::class);
});

test('database check constraint rejects invalid task status', function () {
    $user = User::factory()->create();
    $group = Group::create([
        'name' => 'Gamma Group',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
    ]);
    $project = Project::create([
        'group_id' => $group->id,
        'title' => 'Valid Project',
    ]);

    expect(fn () => Task::create([
        'project_id' => $project->id,
        'title' => 'Bad Status',
        'status' => 'blocked',
    ]))->toThrow(QueryException::class);
});

test('group and user relationships connect to projects, task assignments, and reviewed tasks', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::create([
        'name' => 'Delta Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Design Phase',
    ]);
    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'reviewer_user_id' => $leader->id,
        'title' => 'Wireframes',
    ]);
    $task->assignment()->create(['user_id' => $member->id]);

    expect($group->projects)->toHaveCount(1)
        ->and($member->taskAssignments)->toHaveCount(1)
        ->and($leader->reviewingTasks)->toHaveCount(1)
        ->and($task->assignee?->id)->toBe($member->id)
        ->and($task->reviewer?->id)->toBe($leader->id);
});
