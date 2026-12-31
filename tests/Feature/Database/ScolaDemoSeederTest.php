<?php

use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\ScolaDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();
});

test('demo seeder creates expected actor accounts and enforces 200, 403, and 404 scenarios', function () {
    $this->seed(ScolaDemoSeeder::class);

    $leader = User::where('email', 'leader@scola.test')->firstOrFail();
    $roleLeader = User::where('email', 'roleleader@scola.test')->firstOrFail();
    $member = User::where('email', 'member@scola.test')->firstOrFail();
    $reviewer = User::where('email', 'reviewer@scola.test')->firstOrFail();
    $outsider = User::where('email', 'outsider@scola.test')->firstOrFail();

    $group = Group::firstOrFail();
    $memberTask = Task::whereHas('assignment', fn ($q) => $q->where('user_id', $member->id))->firstOrFail();
    $restrictedTask = Task::whereHas('assignment', fn ($q) => $q->where('user_id', '!=', $member->id))
        ->where('reviewer_user_id', '!=', $member->id)
        ->firstOrFail();

    // 200 scenarios
    $this->actingAs($leader)->get(route('groups.tasks', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('group')
            ->has('tasks')
        );
    $this->actingAs($roleLeader)->get(route('groups.show', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/show')
            ->has('group')
            ->has('members')
        );
    $this->actingAs($member)->get(route('groups.tasks.show', [$group, $memberTask]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/show', false)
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
            ->has('extension_requests')
            ->has('clarifications')
        );
    $this->actingAs($reviewer)->get(route('groups.show', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/show')
            ->has('group')
            ->has('members')
        );

    // 403 Ask Permission scenario for regular member on peer task
    $this->actingAs($member)->get(route('groups.tasks.show', [$group, $restrictedTask]))->assertForbidden();

    // 404 Anti-enumeration scenario for non-member outsider
    $this->actingAs($outsider)->get(route('groups.show', $group))->assertNotFound();
    $this->actingAs($outsider)->get(route('groups.tasks.show', [$group, $memberTask]))->assertNotFound();
});

test('demo seeder is idempotent when run multiple times', function () {
    $this->seed(ScolaDemoSeeder::class);
    $this->seed(ScolaDemoSeeder::class);

    expect(User::count())->toBe(5)
        ->and(Group::count())->toBe(1)
        ->and(Task::count())->toBe(5);
});
