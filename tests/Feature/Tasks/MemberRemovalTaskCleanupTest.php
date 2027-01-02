<?php

use App\Actions\Groups\ClearRemovedMemberAssignmentsAction;
use App\Actions\Groups\LeaveGroupAction;
use App\Actions\Groups\RemoveGroupMemberAction;
use App\Events\Groups\GroupMemberRemoved;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\GroupRoleMember;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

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

test('removing a member clears role leadership and role memberships in that group without affecting other groups', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $other = User::factory()->create();

    $group = Group::create([
        'name' => 'Target Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $member->id]);
    $group->memberships()->create(['user_id' => $other->id]);

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $leader->id]);
    $otherGroup->memberships()->create(['user_id' => $member->id]);

    $ledRole = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Backend',
        'leader_user_id' => $member->id,
    ]);
    $memberRole = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'QA',
        'leader_user_id' => $other->id,
    ]);
    $otherGroupRole = GroupRole::create([
        'group_id' => $otherGroup->id,
        'name' => 'Design',
        'leader_user_id' => $member->id,
    ]);

    GroupRoleMember::create(['role_id' => $ledRole->id, 'user_id' => $member->id]);
    GroupRoleMember::create(['role_id' => $ledRole->id, 'user_id' => $other->id]);
    GroupRoleMember::create(['role_id' => $memberRole->id, 'user_id' => $member->id]);
    GroupRoleMember::create(['role_id' => $otherGroupRole->id, 'user_id' => $member->id]);

    $this->actingAs($leader)
        ->delete(route('groups.members.destroy', [$group, $member]))
        ->assertRedirect();

    $this->assertDatabaseHas('group_roles', [
        'id' => $ledRole->id,
        'leader_user_id' => null,
    ]);
    $this->assertDatabaseHas('group_roles', [
        'id' => $memberRole->id,
        'leader_user_id' => $other->id,
    ]);
    $this->assertDatabaseMissing('group_role_members', [
        'role_id' => $ledRole->id,
        'user_id' => $member->id,
    ]);
    $this->assertDatabaseHas('group_role_members', [
        'role_id' => $ledRole->id,
        'user_id' => $other->id,
    ]);
    $this->assertDatabaseMissing('group_role_members', [
        'role_id' => $memberRole->id,
        'user_id' => $member->id,
    ]);

    $this->assertDatabaseHas('group_roles', [
        'id' => $otherGroupRole->id,
        'leader_user_id' => $member->id,
    ]);
    $this->assertDatabaseHas('group_role_members', [
        'role_id' => $otherGroupRole->id,
        'user_id' => $member->id,
    ]);
});

test('failure during cleanup rolls back member removal and partial task or role updates', function () {
    Event::fake([GroupMemberRemoved::class]);

    $leader = User::factory()->create();
    $member = User::factory()->create();

    $group = Group::create([
        'name' => 'Rollback Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $member->id]);

    $project = $group->projects()->create(['created_by' => $leader->id, 'title' => 'P1']);
    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'reviewer_user_id' => $member->id,
        'title' => 'Unfinished Task',
        'status' => Task::STATUS_IN_PROGRESS,
    ]);
    $task->assignment()->create(['user_id' => $member->id]);

    $role = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Backend',
        'leader_user_id' => $member->id,
    ]);
    GroupRoleMember::create(['role_id' => $role->id, 'user_id' => $member->id]);

    $this->app->bind(ClearRemovedMemberAssignmentsAction::class, function () {
        return new class extends ClearRemovedMemberAssignmentsAction
        {
            public function execute(Group $group, User $user): void
            {
                // Perform partial cleanup before failing to verify the entire transaction rolls back.
                Task::query()
                    ->whereHas('project', fn ($q) => $q->where('group_id', $group->id))
                    ->where('reviewer_user_id', $user->id)
                    ->update(['reviewer_user_id' => null]);

                throw new RuntimeException('Simulated cleanup failure');
            }
        };
    });

    expect(fn () => app(RemoveGroupMemberAction::class)->execute($group, $leader, $member))
        ->toThrow(RuntimeException::class, 'Simulated cleanup failure');

    $this->assertDatabaseHas('group_members', [
        'group_id' => $group->id,
        'user_id' => $member->id,
    ]);
    expect($task->fresh()->reviewer_user_id)->toBe($member->id)
        ->and($task->fresh()->assignment?->user_id)->toBe($member->id);
    $this->assertDatabaseHas('group_roles', [
        'id' => $role->id,
        'leader_user_id' => $member->id,
    ]);
    $this->assertDatabaseHas('group_role_members', [
        'role_id' => $role->id,
        'user_id' => $member->id,
    ]);
    Event::assertNotDispatched(GroupMemberRemoved::class);

    expect(fn () => app(LeaveGroupAction::class)->execute($group, $member))
        ->toThrow(RuntimeException::class, 'Simulated cleanup failure');

    $this->assertDatabaseHas('group_members', [
        'group_id' => $group->id,
        'user_id' => $member->id,
    ]);
    expect($task->fresh()->reviewer_user_id)->toBe($member->id)
        ->and($task->fresh()->assignment?->user_id)->toBe($member->id);
    Event::assertNotDispatched(GroupMemberRemoved::class);
});
