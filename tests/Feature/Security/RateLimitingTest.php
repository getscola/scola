<?php

use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    RateLimiter::clear('*');
});

test('register and forgot password routes return 429 after 6 requests per minute', function () {
    for ($i = 0; $i < 6; $i++) {
        $this->post(route('register'), []);
    }
    $this->post(route('register'), [])->assertStatus(429);

    for ($i = 0; $i < 6; $i++) {
        $this->post(route('password.email'), ['email' => 'nobody@example.com']);
    }
    $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertStatus(429);
});

test('group join and invite lookup routes are throttled', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user)->post(route('groups.join'), ['code' => 'INVALID']);
    }
    $this->actingAs($user)->post(route('groups.join'), ['code' => 'INVALID'])->assertStatus(429);

    for ($i = 0; $i < 20; $i++) {
        $this->actingAs($user)->get(route('invites.show', ['code' => 'INVALID']));
    }
    $this->actingAs($user)->get(route('invites.show', ['code' => 'INVALID']))->assertStatus(429);
});

test('submission upload and access request routes are throttled', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();

    $group = Group::create([
        'name' => 'Throttle Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);
    $group->memberships()->create(['user_id' => $leader->id]);
    $group->memberships()->create(['user_id' => $member->id]);

    $role = GroupRole::create([
        'group_id' => $group->id,
        'name' => 'Backend',
        'leader_user_id' => $leader->id,
    ]);

    $project = $group->projects()->create([
        'created_by' => $leader->id,
        'title' => 'Project',
    ]);

    $task = $project->tasks()->create([
        'created_by' => $leader->id,
        'title' => 'Task',
        'priority' => Task::PRIORITY_MEDIUM,
        'status' => Task::STATUS_TODO,
    ]);

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($member)->post(route('groups.tasks.submissions.store', [$group, $task]), []);
    }
    $this->actingAs($member)->post(route('groups.tasks.submissions.store', [$group, $task]), [])->assertStatus(429);

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($member)->post(route('groups.tasks.access-requests.store', [$group, $task]), ['reason' => 'need access']);
    }
    $this->actingAs($member)->post(route('groups.tasks.access-requests.store', [$group, $task]), ['reason' => 'need access'])->assertStatus(429);

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($member)->post(route('groups.roles.access-requests.store', [$group, $role]), ['reason' => 'need access']);
    }
    $this->actingAs($member)->post(route('groups.roles.access-requests.store', [$group, $role]), ['reason' => 'need access'])->assertStatus(429);
});
