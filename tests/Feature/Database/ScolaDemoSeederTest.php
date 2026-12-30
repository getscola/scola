<?php

use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\ScolaDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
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
    $this->actingAs($leader)->get(route('groups.tasks', $group))->assertOk();
    $this->actingAs($roleLeader)->get(route('groups.show', $group))->assertOk();
    $this->actingAs($member)->get(route('groups.tasks.show', [$group, $memberTask]))->assertOk();
    $this->actingAs($reviewer)->get(route('groups.show', $group))->assertOk();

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
