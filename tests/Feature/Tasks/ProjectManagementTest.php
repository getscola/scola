<?php

use App\Models\Group;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeGroupWithLeaderAndMember(): array
{
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::create([
        'name' => 'Capstone Alpha',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $member->id]);

    return [$group, $leader, $member];
}

test('group leader can create, edit, and archive a project', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    [$group, $leader] = makeGroupWithLeaderAndMember();

    $createResponse = $this->actingAs($leader)->post(route('groups.projects.store', $group), [
        'title' => 'Backend Milestone',
        'description' => 'Deliver core API',
        'target_deadline' => '2027-01-15',
    ]);

    $project = Project::firstOrFail();
    $createResponse->assertRedirect(route('groups.projects.show', [$group, $project]));
    expect($project->title)->toBe('Backend Milestone')
        ->and($project->status)->toBe(Project::STATUS_ACTIVE)
        ->and($project->target_deadline?->toDateString())->toBe('2027-01-15');

    $this->actingAs($leader)
        ->patch(route('groups.projects.update', [$group, $project]), [
            'title' => 'Backend Milestone v2',
            'status' => Project::STATUS_ARCHIVED,
        ])
        ->assertRedirect();

    $project->refresh();
    expect($project->title)->toBe('Backend Milestone v2')
        ->and($project->status)->toBe(Project::STATUS_ARCHIVED);
});

test('regular group members cannot create or update projects', function () {
    [$group, $leader, $member] = makeGroupWithLeaderAndMember();
    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Protected Project',
    ]);

    $this->actingAs($member)
        ->post(route('groups.projects.store', $group), [
            'title' => 'Unauthorized',
        ])
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('groups.projects.update', [$group, $project]), [
            'title' => 'Hijacked',
        ])
        ->assertForbidden();
});

test('non-members and cross-group project urls return 404', function () {
    [$groupA, $leaderA] = makeGroupWithLeaderAndMember();
    [$groupB, $leaderB] = makeGroupWithLeaderAndMember();
    $outsider = User::factory()->create();

    $projectInB = $groupB->projects()->create([
        'created_by' => $leaderB->id,
        'title' => 'Group B Project',
    ]);

    $this->actingAs($outsider)->get(route('groups.projects.index', $groupA))->assertNotFound();
    $this->actingAs($outsider)->get(route('groups.projects.show', [$groupB, $projectInB]))->assertNotFound();
    $this->actingAs($leaderA)->get(route('groups.projects.show', [$groupA, $projectInB]))->assertNotFound();
});

test('projects index exposes only metadata with zero task counts or progress', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    [$group, $leader, $member] = makeGroupWithLeaderAndMember();
    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Docs Sprint',
    ]);
    $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Hidden Task',
    ]);

    $this->actingAs($member)
        ->get(route('groups.projects.index', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/index')
            ->has('group')
            ->has('projects', 1)
            ->where('projects.0.public_id', $project->public_id)
            ->where('projects.0.title', 'Docs Sprint')
            ->missing('projects.0.tasks_count')
            ->missing('projects.0.completed_count')
            ->missing('projects.0.progress_percent')
        );
});
