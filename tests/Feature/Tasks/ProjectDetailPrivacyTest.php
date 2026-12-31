<?php

use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('regular member sees only own assigned or reviewed tasks on project detail with zero aggregates', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    $group = Group::create([
        'name' => 'Privacy Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $alice->id]);
    $group->memberships()->create(['user_id' => $bob->id]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Final Paper',
    ]);

    $aliceTask = $project->tasks()->create(['created_by' => $leader->id, 'title' => 'Alice Task']);
    $aliceTask->assignment()->create(['user_id' => $alice->id]);

    $bobReviewedByAlice = $project->tasks()->create([
        'created_by' => $leader->id,
        'reviewer_user_id' => $alice->id,
        'title' => 'Bob Task Reviewed By Alice',
    ]);
    $bobReviewedByAlice->assignment()->create(['user_id' => $bob->id]);

    $bobPrivate = $project->tasks()->create(['created_by' => $leader->id, 'title' => 'Bob Private Task']);
    $bobPrivate->assignment()->create(['user_id' => $bob->id]);

    $project->tasks()->create(['created_by' => $leader->id, 'title' => 'Unassigned Task']);

    $this->actingAs($alice)
        ->get(route('groups.projects.show', [$group, $project]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/show')
            ->has('group')
            ->where('project.public_id', $project->public_id)
            ->has('tasks', 2)
            ->where('tasks.0.title', 'Alice Task')
            ->where('tasks.1.title', 'Bob Task Reviewed By Alice')
            ->missing('tasks_count')
            ->missing('completed_count')
            ->missing('progress_percent')
            ->missing('project.tasks_count')
        );

    $this->actingAs($leader)
        ->get(route('groups.projects.show', [$group, $project]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/show')
            ->has('group')
            ->has('project')
            ->has('tasks', 4)
        );

    $this->actingAs($alice)
        ->get(route('groups.my-tasks', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/my-tasks')
            ->has('group')
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Alice Task')
        );
});

test('leader task board is forbidden for regular members and filterable for group leader', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $leader = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::create([
        'name' => 'Board Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $member->id]);

    $project = $group->projects()->create(['created_by' => $leader->id, 'title' => 'P1']);
    $urgent = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Urgent Task',
        'priority' => Task::PRIORITY_URGENT,
    ]);
    $urgent->assignment()->create(['user_id' => $member->id]);

    $low = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Low Task',
        'priority' => Task::PRIORITY_LOW,
    ]);
    $low->assignment()->create(['user_id' => $leader->id]);

    $this->actingAs($member)->get(route('groups.tasks', $group))->assertForbidden();

    $this->actingAs($leader)
        ->get(route('groups.tasks', ['group' => $group, 'priority' => Task::PRIORITY_URGENT]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index')
            ->has('group')
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Urgent Task')
        );
});
