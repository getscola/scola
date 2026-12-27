<?php

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
});

test('shared inertia props for guests follow strict allowlist', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
            ->where('unread_notifications_count', 0)
            ->where('groups', [])
            ->where('flash.success', null)
            ->where('flash.error', null)
            ->missing('name')
            ->missing('quote')
            ->has('errors')
        );
});

test('shared inertia props for authenticated users expose only allowlisted fields', function () {
    $user = User::factory()->create([
        'name' => 'Maria Santos',
        'email' => 'maria@school.edu',
        'google_id' => 'google-secret-id-123',
        'messenger_url' => 'https://m.me/mariasantos',
    ]);

    $otherUser = User::factory()->create();

    $this->actingAs($user)->post(route('groups.store'), ['name' => 'Alpha Thesis']);
    $ledGroup = Group::where('name', 'Alpha Thesis')->firstOrFail();

    $this->actingAs($otherUser)->post(route('groups.store'), ['name' => 'Beta Research']);
    $memberGroup = Group::where('name', 'Beta Research')->firstOrFail();
    $memberGroup->members()->attach($user->id);

    $this->actingAs($user)
        ->withSession([
            'success' => 'Saved cleanly.',
            'error' => 'Something blocked.',
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('name')
            ->missing('quote')
            ->where('auth.user', [
                'id' => $user->id,
                'name' => 'Maria Santos',
                'email' => 'maria@school.edu',
                'email_verified_at' => $user->email_verified_at?->toJSON(),
                'messenger_url' => 'https://m.me/mariasantos',
            ])
            ->where('unread_notifications_count', 0)
            ->has('groups', 2)
            ->where('groups.0', [
                'public_id' => $ledGroup->public_id,
                'name' => 'Alpha Thesis',
                'is_leader' => true,
            ])
            ->where('groups.1', [
                'public_id' => $memberGroup->public_id,
                'name' => 'Beta Research',
                'is_leader' => false,
            ])
            ->where('flash.success', 'Saved cleanly.')
            ->where('flash.error', 'Something blocked.')
            ->has('errors')
        );
});

test('unmatched 404 route renders inertia error page with shared props and no leaked details', function () {
    $user = User::factory()->create([
        'name' => 'Jose Rizal',
        'email' => 'jose@school.edu',
        'messenger_url' => null,
    ]);

    $this->actingAs($user)->post(route('groups.store'), ['name' => 'Capstone Group']);
    $group = Group::where('name', 'Capstone Group')->firstOrFail();

    $this->actingAs($user)
        ->get('/this-route-definitely-does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 404)
            ->missing('message')
            ->missing('exception')
            ->missing('trace')
            ->where('auth.user', [
                'id' => $user->id,
                'name' => 'Jose Rizal',
                'email' => 'jose@school.edu',
                'email_verified_at' => $user->email_verified_at?->toJSON(),
                'messenger_url' => null,
            ])
            ->where('unread_notifications_count', 0)
            ->where('groups.0', [
                'public_id' => $group->public_id,
                'name' => 'Capstone Group',
                'is_leader' => true,
            ])
            ->where('flash.success', null)
            ->where('flash.error', null)
        );
});

test('guest hitting unmatched 404 route renders inertia error page cleanly', function () {
    $this->get('/missing-guest-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 404)
            ->where('auth.user', null)
            ->where('unread_notifications_count', 0)
            ->where('groups', [])
            ->where('flash.success', null)
            ->where('flash.error', null)
            ->missing('message')
            ->missing('exception')
        );
});

test('forbidden 403 response renders inertia error page with shared props and no leaked details', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create([
        'name' => 'Ana Cruz',
        'email' => 'ana@school.edu',
    ]);

    $this->actingAs($leader)->post(route('groups.store'), ['name' => 'Thesis Team']);
    $group = Group::where('name', 'Thesis Team')->firstOrFail();
    $group->members()->attach($member->id);

    $this->actingAs($member)
        ->get(route('groups.settings', $group))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 403)
            ->missing('message')
            ->missing('exception')
            ->missing('trace')
            ->where('auth.user', [
                'id' => $member->id,
                'name' => 'Ana Cruz',
                'email' => 'ana@school.edu',
                'email_verified_at' => $member->email_verified_at?->toJSON(),
                'messenger_url' => null,
            ])
            ->where('unread_notifications_count', 0)
            ->where('groups.0', [
                'public_id' => $group->public_id,
                'name' => 'Thesis Team',
                'is_leader' => false,
            ])
        );
});
