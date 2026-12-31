<?php

use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionVote;
use App\Models\Group;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makeElectionFixture(): array
{
    $leader = User::factory()->create();
    $creator = User::factory()->create();
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $member = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Election Test Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    foreach ([$leader, $creator, $alice, $bob, $member] as $user) {
        $group->memberships()->create(['user_id' => $user->id]);
    }

    $otherGroup = Group::create([
        'name' => 'Other Group',
        'creator_user_id' => $outsider->id,
        'leader_user_id' => $outsider->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $outsider->id]);

    return compact(
        'leader',
        'creator',
        'alice',
        'bob',
        'member',
        'outsider',
        'group',
        'otherGroup',
    );
}

test('database enforces election status check constraint and unique indexes', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $creator = $fixture['creator'];
    $alice = $fixture['alice'];
    $member = $fixture['member'];

    expect(fn () => DB::transaction(fn () => DB::table('elections')->insert([
        'group_id' => $group->id,
        'created_by' => $creator->id,
        'status' => 'invalid_status',
        'closes_at' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);

    $election = Election::create([
        'group_id' => $group->id,
        'created_by' => $creator->id,
        'status' => Election::STATUS_NOMINATING,
        'closes_at' => now()->addDay(),
    ]);

    $candidate = ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $alice->id,
        'consented' => true,
    ]);

    expect(fn () => DB::transaction(fn () => ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $alice->id,
        'consented' => false,
    ])))->toThrow(QueryException::class);

    ElectionVote::create([
        'election_id' => $election->id,
        'candidate_id' => $candidate->id,
        'voter_user_id' => $member->id,
    ]);

    expect(fn () => DB::transaction(fn () => ElectionVote::create([
        'election_id' => $election->id,
        'candidate_id' => $candidate->id,
        'voter_user_id' => $member->id,
    ])))->toThrow(QueryException::class);
});

test('full lifecycle transfers leadership and creates role assignment on accept', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $creator = $fixture['creator'];
    $alice = $fixture['alice'];
    $bob = $fixture['bob'];
    $member = $fixture['member'];
    $leader = $fixture['leader'];

    $this->actingAs($creator)
        ->post(route('groups.elections.store', $group), [
            'closes_at' => now()->addDays(2)->toIso8601String(),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $election = Election::firstOrFail();
    expect($election->status)->toBe(Election::STATUS_NOMINATING);
    expect($election->created_by)->toBe($creator->id);

    $this->actingAs($member)
        ->post(route('groups.elections.nominate', [$group, $election]), [
            'user_id' => $alice->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->post(route('groups.elections.nominate', [$group, $election]), [
            'user_id' => $bob->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($alice)
        ->post(route('groups.elections.consent', [$group, $election]), [
            'consented' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($bob)
        ->post(route('groups.elections.consent', [$group, $election]), [
            'consented' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $aliceCandidate = ElectionCandidate::where('election_id', $election->id)->where('user_id', $alice->id)->firstOrFail();
    $bobCandidate = ElectionCandidate::where('election_id', $election->id)->where('user_id', $bob->id)->firstOrFail();

    $this->actingAs($creator)
        ->post(route('groups.elections.open', [$group, $election]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($election->refresh()->status)->toBe(Election::STATUS_OPEN);

    // Live vote counts must be hidden while open.
    $this->actingAs($member)
        ->post(route('groups.elections.vote', [$group, $election]), [
            'candidate_id' => $aliceCandidate->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($leader)
        ->post(route('groups.elections.vote', [$group, $election]), [
            'candidate_id' => $aliceCandidate->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($creator)
        ->post(route('groups.elections.vote', [$group, $election]), [
            'candidate_id' => $bobCandidate->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->get(route('groups.elections.index', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('elections/index', false)
            ->has('group')
            ->has('members')
            ->has('elections', 1)
            ->where('elections.0.has_voted', true)
            ->missing('elections.0.total_votes')
            ->missing('elections.0.winner')
            ->missing('elections.0.candidates.0.vote_count')
            ->missing('elections.0.candidates.1.vote_count')
        );

    $this->actingAs($leader)
        ->post(route('groups.elections.close', [$group, $election]))
        ->assertRedirect()
        ->assertSessionHas('success');

    $election->refresh();
    expect($election->status)->toBe(Election::STATUS_CLOSED);
    expect($election->closed_at)->not->toBeNull();
    expect($election->winner_user_id)->toBe($alice->id);

    // Results are revealed after close.
    $this->actingAs($member)
        ->get(route('groups.elections.index', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('elections/index', false)
            ->has('group')
            ->has('members')
            ->has('elections')
            ->where('elections.0.status', Election::STATUS_CLOSED)
            ->where('elections.0.total_votes', 3)
            ->where('elections.0.winner.id', $alice->id)
        );

    $this->actingAs($alice)
        ->post(route('groups.elections.respond', [$group, $election]), [
            'decision' => Election::RESPONSE_ACCEPT,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($election->refresh()->status)->toBe(Election::STATUS_ACCEPTED);
    expect($group->refresh()->leader_user_id)->toBe($alice->id);
    expect(RoleAssignment::where('group_id', $group->id)
        ->where('user_id', $alice->id)
        ->where('role_name', 'Group Leader')
        ->exists()
    )->toBeTrue();
});

test('declining election result leaves leadership unchanged and reveals final tallies', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $alice = $fixture['alice'];
    $member = $fixture['member'];

    $election = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_OPEN,
        'closes_at' => now()->addDay(),
    ]);

    $candidate = ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $alice->id,
        'consented' => true,
    ]);

    ElectionVote::create([
        'election_id' => $election->id,
        'candidate_id' => $candidate->id,
        'voter_user_id' => $member->id,
    ]);

    $this->actingAs($leader)
        ->post(route('groups.elections.close', [$group, $election]))
        ->assertRedirect();

    $this->actingAs($alice)
        ->post(route('groups.elections.respond', [$group, $election]), [
            'decision' => Election::RESPONSE_DECLINE,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($election->refresh()->status)->toBe(Election::STATUS_DECLINED);
    expect($group->refresh()->leader_user_id)->toBe($leader->id);
    expect(RoleAssignment::where('group_id', $group->id)->where('user_id', $alice->id)->exists())->toBeFalse();

    $this->actingAs($member)
        ->get(route('groups.elections.index', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('elections/index', false)
            ->has('group')
            ->has('members')
            ->has('elections')
            ->where('elections.0.status', Election::STATUS_DECLINED)
            ->where('elections.0.total_votes', 1)
            ->where('elections.0.winner.id', $alice->id)
        );
});

test('incumbent leader winning re-election can accept without throwing', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $member = $fixture['member'];

    $election = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_OPEN,
        'closes_at' => now()->addDay(),
    ]);

    $leaderCandidate = ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $leader->id,
        'consented' => true,
    ]);

    ElectionVote::create([
        'election_id' => $election->id,
        'candidate_id' => $leaderCandidate->id,
        'voter_user_id' => $member->id,
    ]);

    $this->actingAs($leader)
        ->post(route('groups.elections.close', [$group, $election]))
        ->assertRedirect();

    expect($election->refresh()->winner_user_id)->toBe($leader->id);

    $this->actingAs($leader)
        ->post(route('groups.elections.respond', [$group, $election]), [
            'decision' => Election::RESPONSE_ACCEPT,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($election->refresh()->status)->toBe(Election::STATUS_ACCEPTED);
    expect($group->refresh()->leader_user_id)->toBe($leader->id);
});

test('non-consented candidate cannot be sole basis to open or receive votes', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $alice = $fixture['alice'];
    $bob = $fixture['bob'];
    $member = $fixture['member'];

    $election = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_NOMINATING,
        'closes_at' => now()->addDay(),
    ]);

    $unconsented = ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $alice->id,
        'consented' => false,
    ]);

    $this->actingAs($leader)
        ->post(route('groups.elections.open', [$group, $election]))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($election->refresh()->status)->toBe(Election::STATUS_NOMINATING);

    ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $bob->id,
        'consented' => true,
    ]);

    $this->actingAs($leader)
        ->post(route('groups.elections.open', [$group, $election]))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->post(route('groups.elections.vote', [$group, $election]), [
            'candidate_id' => $unconsented->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ElectionVote::count())->toBe(0);
});

test('duplicate nomination and duplicate vote are rejected gracefully', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $alice = $fixture['alice'];
    $member = $fixture['member'];

    $election = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_NOMINATING,
        'closes_at' => now()->addDay(),
    ]);

    $this->actingAs($member)
        ->post(route('groups.elections.nominate', [$group, $election]), [
            'user_id' => $alice->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->post(route('groups.elections.nominate', [$group, $election]), [
            'user_id' => $alice->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ElectionCandidate::where('election_id', $election->id)->count())->toBe(1);

    $this->actingAs($alice)
        ->post(route('groups.elections.consent', [$group, $election]), [
            'consented' => true,
        ])
        ->assertRedirect();

    $candidate = ElectionCandidate::where('election_id', $election->id)->firstOrFail();

    $this->actingAs($leader)
        ->post(route('groups.elections.open', [$group, $election]))
        ->assertRedirect();

    $this->actingAs($member)
        ->post(route('groups.elections.vote', [$group, $election]), [
            'candidate_id' => $candidate->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($member)
        ->post(route('groups.elections.vote', [$group, $election]), [
            'candidate_id' => $candidate->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ElectionVote::where('election_id', $election->id)->count())->toBe(1);
});

test('tie or zero votes result in null winner', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $alice = $fixture['alice'];
    $bob = $fixture['bob'];
    $member = $fixture['member'];

    // Tie scenario
    $tiedElection = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_OPEN,
        'closes_at' => now()->addDay(),
    ]);

    $aliceCand = ElectionCandidate::create([
        'election_id' => $tiedElection->id,
        'user_id' => $alice->id,
        'consented' => true,
    ]);
    $bobCand = ElectionCandidate::create([
        'election_id' => $tiedElection->id,
        'user_id' => $bob->id,
        'consented' => true,
    ]);

    ElectionVote::create([
        'election_id' => $tiedElection->id,
        'candidate_id' => $aliceCand->id,
        'voter_user_id' => $leader->id,
    ]);
    ElectionVote::create([
        'election_id' => $tiedElection->id,
        'candidate_id' => $bobCand->id,
        'voter_user_id' => $member->id,
    ]);

    $this->actingAs($leader)
        ->post(route('groups.elections.close', [$group, $tiedElection]))
        ->assertRedirect();

    expect($tiedElection->refresh()->status)->toBe(Election::STATUS_CLOSED);
    expect($tiedElection->winner_user_id)->toBeNull();

    // Zero votes scenario
    $emptyElection = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_OPEN,
        'closes_at' => now()->addDay(),
    ]);
    ElectionCandidate::create([
        'election_id' => $emptyElection->id,
        'user_id' => $alice->id,
        'consented' => true,
    ]);

    $this->actingAs($leader)
        ->post(route('groups.elections.close', [$group, $emptyElection]))
        ->assertRedirect();

    expect($emptyElection->refresh()->status)->toBe(Election::STATUS_CLOSED);
    expect($emptyElection->winner_user_id)->toBeNull();
});

test('non-members and cross-group election ids get 404 while unauthorized members get 403', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $otherGroup = $fixture['otherGroup'];
    $leader = $fixture['leader'];
    $creator = $fixture['creator'];
    $alice = $fixture['alice'];
    $member = $fixture['member'];
    $outsider = $fixture['outsider'];

    $election = Election::create([
        'group_id' => $group->id,
        'created_by' => $creator->id,
        'status' => Election::STATUS_NOMINATING,
        'closes_at' => now()->addDay(),
    ]);

    ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $alice->id,
        'consented' => true,
    ]);

    $otherElection = Election::create([
        'group_id' => $otherGroup->id,
        'created_by' => $outsider->id,
        'status' => Election::STATUS_NOMINATING,
        'closes_at' => now()->addDay(),
    ]);

    // Non-member receives 404
    $this->actingAs($outsider)
        ->get(route('groups.elections.index', $group))
        ->assertNotFound();

    $this->actingAs($outsider)
        ->post(route('groups.elections.store', $group), [
            'closes_at' => now()->addDay()->toIso8601String(),
        ])
        ->assertNotFound();

    // Cross-group election ID receives 404 via scoped bindings
    $this->actingAs($leader)
        ->post(route('groups.elections.open', [$group, $otherElection]))
        ->assertNotFound();

    // Non-candidate trying to consent gets 403
    $this->actingAs($member)
        ->post(route('groups.elections.consent', [$group, $election]), [
            'consented' => true,
        ])
        ->assertForbidden();

    // Non-creator / non-leader trying to open gets 403
    $this->actingAs($member)
        ->post(route('groups.elections.open', [$group, $election]))
        ->assertForbidden();

    // Non-creator / non-leader trying to close gets 403
    $election->update(['status' => Election::STATUS_OPEN]);
    $this->actingAs($member)
        ->post(route('groups.elections.close', [$group, $election]))
        ->assertForbidden();

    // Non-winner trying to respond gets 403
    $election->update([
        'status' => Election::STATUS_CLOSED,
        'closed_at' => now(),
        'winner_user_id' => $alice->id,
    ]);

    $this->actingAs($member)
        ->post(route('groups.elections.respond', [$group, $election]), [
            'decision' => Election::RESPONSE_ACCEPT,
        ])
        ->assertForbidden();
});

test('expired open election finalizes on read and rejects votes after closing time', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $alice = $fixture['alice'];
    $member = $fixture['member'];

    $expiredOnRead = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_OPEN,
        'closes_at' => now()->subMinute(),
    ]);

    $cand1 = ElectionCandidate::create([
        'election_id' => $expiredOnRead->id,
        'user_id' => $alice->id,
        'consented' => true,
    ]);
    ElectionVote::create([
        'election_id' => $expiredOnRead->id,
        'candidate_id' => $cand1->id,
        'voter_user_id' => $member->id,
    ]);

    $this->actingAs($member)
        ->get(route('groups.elections.index', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('elections/index', false)
            ->has('group')
            ->has('members')
            ->has('elections')
            ->where('elections.0.status', Election::STATUS_CLOSED)
            ->where('elections.0.winner.id', $alice->id)
            ->where('elections.0.total_votes', 1)
        );

    expect($expiredOnRead->refresh()->status)->toBe(Election::STATUS_CLOSED);
    expect($expiredOnRead->winner_user_id)->toBe($alice->id);

    // Expired on vote action commits close before rejecting vote
    $expiredOnVote = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_OPEN,
        'closes_at' => now()->subMinute(),
    ]);

    $cand2 = ElectionCandidate::create([
        'election_id' => $expiredOnVote->id,
        'user_id' => $alice->id,
        'consented' => true,
    ]);

    $this->actingAs($member)
        ->post(route('groups.elections.vote', [$group, $expiredOnVote]), [
            'candidate_id' => $cand2->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($expiredOnVote->refresh()->status)->toBe(Election::STATUS_CLOSED);
    expect($expiredOnVote->closed_at)->not->toBeNull();
    expect(ElectionVote::where('election_id', $expiredOnVote->id)->count())->toBe(0);
});

test('deleting a voter nulls voter_user_id while preserving vote tally', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $alice = $fixture['alice'];
    $member = $fixture['member'];

    $election = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_OPEN,
        'closes_at' => now()->addDay(),
    ]);

    $candidate = ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $alice->id,
        'consented' => true,
    ]);

    $vote = ElectionVote::create([
        'election_id' => $election->id,
        'candidate_id' => $candidate->id,
        'voter_user_id' => $member->id,
    ]);

    $member->delete();

    expect($vote->refresh()->voter_user_id)->toBeNull();

    $this->actingAs($leader)
        ->post(route('groups.elections.close', [$group, $election]))
        ->assertRedirect();

    expect($election->refresh()->status)->toBe(Election::STATUS_CLOSED);
    expect($election->winner_user_id)->toBe($alice->id);
});

test('live vote counts are hidden while nominating and non-members cannot be nominated', function () {
    $fixture = makeElectionFixture();
    $group = $fixture['group'];
    $leader = $fixture['leader'];
    $alice = $fixture['alice'];
    $outsider = $fixture['outsider'];

    $election = Election::create([
        'group_id' => $group->id,
        'created_by' => $leader->id,
        'status' => Election::STATUS_NOMINATING,
        'closes_at' => now()->addDay(),
    ]);

    ElectionCandidate::create([
        'election_id' => $election->id,
        'user_id' => $alice->id,
        'consented' => false,
    ]);

    $this->actingAs($leader)
        ->get(route('groups.elections.index', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('elections/index', false)
            ->has('group')
            ->has('members')
            ->has('elections')
            ->where('elections.0.status', Election::STATUS_NOMINATING)
            ->where('elections.0.candidates.0.consented', false)
            ->missing('elections.0.total_votes')
            ->missing('elections.0.winner')
            ->missing('elections.0.candidates.0.vote_count')
        );

    $this->actingAs($leader)
        ->post(route('groups.elections.nominate', [$group, $election]), [
            'user_id' => $outsider->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ElectionCandidate::where('election_id', $election->id)->where('user_id', $outsider->id)->exists())->toBeFalse();
});
