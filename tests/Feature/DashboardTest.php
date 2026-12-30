<?php

use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $this->actingAs(User::factory()->create());

    $this->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('assigned_tasks', [])
        );
});

test('dashboard returns only the signed-in user assigned tasks from active member groups', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $user = User::factory()->create();
    $peer = User::factory()->create();

    $activeGroup = Group::create([
        'name' => 'Active Study Group',
        'creator_user_id' => $peer->id,
        'leader_user_id' => $peer->id,
    ]);
    $activeGroup->memberships()->create(['user_id' => $peer->id]);
    $activeGroup->memberships()->create(['user_id' => $user->id]);

    $activeProject = $activeGroup->projects()->create([
        'created_by' => $peer->id,
        'title' => 'Final Paper',
    ]);

    $dueAt = now()->addDays(3)->startOfSecond();
    $myTask = $activeProject->tasks()->create([
        'created_by' => $peer->id,
        'title' => 'Write Literature Review',
        'priority' => Task::PRIORITY_HIGH,
        'status' => Task::STATUS_IN_PROGRESS,
        'due_at' => $dueAt,
    ]);
    $myTask->assignment()->create([
        'user_id' => $user->id,
        'assigned_by' => $peer->id,
    ]);

    $peerTask = $activeProject->tasks()->create([
        'created_by' => $peer->id,
        'title' => 'Peer Only Task',
        'priority' => Task::PRIORITY_LOW,
        'status' => Task::STATUS_TODO,
    ]);
    $peerTask->assignment()->create([
        'user_id' => $peer->id,
        'assigned_by' => $peer->id,
    ]);

    $archivedGroup = Group::create([
        'name' => 'Archived Group',
        'creator_user_id' => $user->id,
        'leader_user_id' => $user->id,
        'archived_at' => now(),
    ]);
    $archivedGroup->memberships()->create(['user_id' => $user->id]);
    $archivedProject = $archivedGroup->projects()->create([
        'created_by' => $user->id,
        'title' => 'Old Project',
    ]);
    $archivedTask = $archivedProject->tasks()->create([
        'created_by' => $user->id,
        'title' => 'Archived Task',
        'priority' => Task::PRIORITY_MEDIUM,
        'status' => Task::STATUS_TODO,
    ]);
    $archivedTask->assignment()->create([
        'user_id' => $user->id,
        'assigned_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('assigned_tasks', 1)
            ->where('assigned_tasks.0', [
                'public_id' => $myTask->public_id,
                'title' => 'Write Literature Review',
                'status' => Task::STATUS_IN_PROGRESS,
                'priority' => Task::PRIORITY_HIGH,
                'due_at' => $dueAt->toIso8601String(),
                'project' => [
                    'public_id' => $activeProject->public_id,
                    'title' => 'Final Paper',
                ],
                'group' => [
                    'public_id' => $activeGroup->public_id,
                    'name' => 'Active Study Group',
                ],
            ])
        );
});

test('unverified users are redirected from dashboard to verification notice', function () {
    $this->actingAs(User::factory()->unverified()->create());

    $this->get('/dashboard')->assertRedirect(route('verification.notice', absolute: false));
});
