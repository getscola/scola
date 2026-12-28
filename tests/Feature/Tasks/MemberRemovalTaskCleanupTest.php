<?php

use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('removing a member clears reviewer assignments and unassigns unfinished tasks while preserving completed ones', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $other = User::factory()->create();

    $group = Group::create([
        'name' => 'Cleanup Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $member->id]);
    $group->memberships()->create(['user_id' => $other->id]);

    $project = $group->projects()->create(['created_by' => $leader->id, 'title' => 'P1']);

    $unfinished = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Unfinished Task',
        'status' => Task::STATUS_IN_PROGRESS,
    ]);
    $unfinished->assignment()->create(['user_id' => $member->id]);

    $completed = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Completed Task',
        'status' => Task::STATUS_COMPLETED,
    ]);
    $completed->assignment()->create(['user_id' => $member->id]);

    $reviewed = $project->tasks()->create([
        'created_by' => $leader->id,
        'reviewer_user_id' => $member->id,
        'title' => 'Reviewed Task',
    ]);
    $reviewed->assignment()->create(['user_id' => $other->id]);

    $this->actingAs($leader)
        ->delete(route('groups.members.destroy', [$group, $member]))
        ->assertRedirect();

    expect($unfinished->fresh()->assignment)->toBeNull()
        ->and($completed->fresh()->assignment?->user_id)->toBe($member->id)
        ->and($reviewed->fresh()->reviewer_user_id)->toBeNull();
});
