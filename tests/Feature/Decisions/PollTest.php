<?php

use App\Actions\Decisions\CastPollVoteAction;
use App\Actions\Decisions\CreatePollAction;
use App\Exceptions\Decisions\PollActionException;
use App\Models\Group;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makePollFixture(): array
{
    $leader = User::factory()->create();
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $thirdMember = User::factory()->create();
    $outsider = User::factory()->create();

    $group = Group::create([
        'name' => 'Polls Test Group',
        'creator_user_id' => $leader->id,
        'leader_user_id' => $leader->id,
    ]);

    foreach ([$leader, $creator, $member, $thirdMember] as $user) {
        $group->memberships()->create(['user_id' => $user->id]);
    }

    $otherGroup = Group::create([
        'name' => 'Other Polls Group',
        'creator_user_id' => $outsider->id,
        'leader_user_id' => $outsider->id,
    ]);
    $otherGroup->memberships()->create(['user_id' => $outsider->id]);

    return compact(
        'leader',
        'creator',
        'member',
        'thirdMember',
        'outsider',
        'group',
        'otherGroup',
    );
}

test('active member can create a poll with two or more distinct options', function () {
    $fixture = makePollFixture();
    $closesAt = now()->addDays(2)->toIso8601String();

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.store', $fixture['group']), [
            'question' => 'When should we meet?',
            'rule' => Poll::RULE_MAJORITY,
            'closes_at' => $closesAt,
            'options' => ['Monday', 'Wednesday', 'Friday'],
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Poll created.');

    $poll = Poll::query()->with('options')->firstOrFail();
    expect($poll->group_id)->toBe($fixture['group']->id)
        ->and($poll->created_by)->toBe($fixture['member']->id)
        ->and($poll->question)->toBe('When should we meet?')
        ->and($poll->rule)->toBe(Poll::RULE_MAJORITY)
        ->and($poll->status)->toBe(Poll::STATUS_OPEN)
        ->and($poll->options->pluck('label')->all())->toBe(['Monday', 'Wednesday', 'Friday']);
});

test('creating a poll rejects fewer than two options, duplicate options, invalid rule, or past closing time', function () {
    $fixture = makePollFixture();
    $future = now()->addDay()->toIso8601String();

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.store', $fixture['group']), [
            'question' => 'Too few options',
            'rule' => Poll::RULE_MAJORITY,
            'closes_at' => $future,
            'options' => ['Only one'],
        ])
        ->assertSessionHasErrors('options');

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.store', $fixture['group']), [
            'question' => 'Duplicate options',
            'rule' => Poll::RULE_MAJORITY,
            'closes_at' => $future,
            'options' => ['Yes', ' yes '],
        ])
        ->assertSessionHasErrors('options.0', 'options.1');

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.store', $fixture['group']), [
            'question' => 'Past close time',
            'rule' => Poll::RULE_MAJORITY,
            'closes_at' => now()->subMinute()->toIso8601String(),
            'options' => ['A', 'B'],
        ])
        ->assertSessionHasErrors('closes_at');

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.store', $fixture['group']), [
            'question' => 'Bad rule',
            'rule' => 'plurality',
            'closes_at' => $future,
            'options' => ['A', 'B'],
        ])
        ->assertSessionHasErrors('rule');

    expect(Poll::count())->toBe(0);
});

test('guests redirect to login, non-members receive 404, and cross-group poll ids receive 404', function () {
    $fixture = makePollFixture();
    $action = app(CreatePollAction::class);

    $otherPoll = $action->execute(
        $fixture['otherGroup'],
        $fixture['outsider'],
        'Other group poll?',
        Poll::RULE_MAJORITY,
        ['One', 'Two'],
        now()->addDay(),
    );
    $otherOption = $otherPoll->options->first();

    $this->get(route('groups.polls.index', $fixture['group']))
        ->assertRedirect(route('login'));

    $this->actingAs($fixture['outsider'])
        ->get(route('groups.polls.index', $fixture['group']))
        ->assertNotFound();

    $this->actingAs($fixture['outsider'])
        ->post(route('groups.polls.store', $fixture['group']), [
            'question' => 'Intruder poll',
            'rule' => Poll::RULE_MAJORITY,
            'closes_at' => now()->addDay()->toIso8601String(),
            'options' => ['A', 'B'],
        ])
        ->assertNotFound();

    $this->actingAs($fixture['leader'])
        ->post(route('groups.polls.vote', [$fixture['group'], $otherPoll]), [
            'poll_option_id' => $otherOption->id,
        ])
        ->assertNotFound();

    $this->actingAs($fixture['leader'])
        ->post(route('groups.polls.close', [$fixture['group'], $otherPoll]))
        ->assertNotFound();

    $this->actingAs($fixture['leader'])
        ->post(route('groups.polls.cancel', [$fixture['group'], $otherPoll]))
        ->assertNotFound();
});

test('open poll hides vote counts completely and reports has_voted accurately per viewer', function () {
    $fixture = makePollFixture();
    $createPoll = app(CreatePollAction::class);

    $poll = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Preferred framework?',
        Poll::RULE_MAJORITY,
        ['Laravel', 'Rails'],
        now()->addDay(),
    );

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.vote', [$fixture['group'], $poll]), [
            'poll_option_id' => $poll->options[0]->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Vote recorded.');

    $this->actingAs($fixture['member'])
        ->get(route('groups.polls.index', $fixture['group']))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($poll) {
            $page->component('polls/index', false)->has('group')->has('polls', 1);
            $data = $page->toArray()['props']['polls'][0];

            expect($data['id'])->toBe($poll->id)
                ->and($data['status'])->toBe(Poll::STATUS_OPEN)
                ->and($data['has_voted'])->toBeTrue()
                ->and($data)->not->toHaveKeys(['total_votes', 'outcome', 'winning_option_id']);

            foreach ($data['options'] as $option) {
                expect($option)->toHaveKeys(['id', 'label'])
                    ->and($option)->not->toHaveKey('votes_count');
            }
        });

    $this->actingAs($fixture['leader'])
        ->get(route('groups.polls.index', $fixture['group']))
        ->assertOk()
        ->assertInertia(function (Assert $page) {
            $page->component('polls/index', false)->has('group')->has('polls');
            $data = $page->toArray()['props']['polls'][0];
            expect($data['has_voted'])->toBeFalse()
                ->and($data)->not->toHaveKeys(['total_votes', 'outcome', 'winning_option_id']);
        });
});

test('duplicate vote is rejected and enforces one final vote per member', function () {
    $fixture = makePollFixture();
    $poll = app(CreatePollAction::class)->execute(
        $fixture['group'],
        $fixture['creator'],
        'Pick a color',
        Poll::RULE_MAJORITY,
        ['Red', 'Blue'],
        now()->addDay(),
    );

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.vote', [$fixture['group'], $poll]), [
            'poll_option_id' => $poll->options[0]->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Vote recorded.');

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.vote', [$fixture['group'], $poll]), [
            'poll_option_id' => $poll->options[1]->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'You have already voted in this poll.');

    expect(PollVote::where('poll_id', $poll->id)->count())->toBe(1);

    expect(fn () => PollVote::create([
        'poll_id' => $poll->id,
        'poll_option_id' => $poll->options[1]->id,
        'user_id' => $fixture['member']->id,
    ]))->toThrow(QueryException::class);
});

test('voting for an option from a different poll is rejected', function () {
    $fixture = makePollFixture();
    $createPoll = app(CreatePollAction::class);

    $pollA = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Poll A',
        Poll::RULE_MAJORITY,
        ['A1', 'A2'],
        now()->addDay(),
    );
    $pollB = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Poll B',
        Poll::RULE_MAJORITY,
        ['B1', 'B2'],
        now()->addDay(),
    );

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.vote', [$fixture['group'], $pollA]), [
            'poll_option_id' => $pollB->options[0]->id,
        ])
        ->assertSessionHasErrors('poll_option_id');

    expect(fn () => app(CastPollVoteAction::class)->execute(
        $fixture['group'],
        $pollA,
        $pollB->options[0],
        $fixture['member'],
    ))->toThrow(PollActionException::class);

    expect(PollVote::count())->toBe(0);
});

test('only poll creator or group leader can close or cancel a poll early', function () {
    $fixture = makePollFixture();
    $createPoll = app(CreatePollAction::class);

    $poll = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Release day?',
        Poll::RULE_MAJORITY,
        ['Thursday', 'Friday'],
        now()->addDay(),
    );

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.close', [$fixture['group'], $poll]))
        ->assertForbidden();

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.cancel', [$fixture['group'], $poll]))
        ->assertForbidden();

    $this->actingAs($fixture['creator'])
        ->post(route('groups.polls.close', [$fixture['group'], $poll]))
        ->assertRedirect()
        ->assertSessionHas('success', 'Poll closed.');

    expect($poll->fresh()->isClosed())->toBeTrue()
        ->and($poll->fresh()->closed_at)->not->toBeNull();

    $pollTwo = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Second poll?',
        Poll::RULE_MAJORITY,
        ['Yes', 'No'],
        now()->addDay(),
    );

    $this->actingAs($fixture['leader'])
        ->post(route('groups.polls.cancel', [$fixture['group'], $pollTwo]))
        ->assertRedirect()
        ->assertSessionHas('success', 'Poll cancelled.');

    expect($pollTwo->fresh()->isCancelled())->toBeTrue()
        ->and($pollTwo->fresh()->closed_at)->not->toBeNull();
});

test('closing reveals counts and evaluates majority and unanimous outcomes accurately', function () {
    $fixture = makePollFixture();
    $createPoll = app(CreatePollAction::class);
    $vote = app(CastPollVoteAction::class);

    // 1. Majority winner (2 vs 1 -> strict >50%)
    $majorityWinner = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Majority winner?',
        Poll::RULE_MAJORITY,
        ['Option A', 'Option B'],
        now()->addDay(),
    );
    $vote->execute($fixture['group'], $majorityWinner, $majorityWinner->options[0], $fixture['creator']);
    $vote->execute($fixture['group'], $majorityWinner, $majorityWinner->options[0], $fixture['member']);
    $vote->execute($fixture['group'], $majorityWinner, $majorityWinner->options[1], $fixture['thirdMember']);

    // 2. Majority tie (1 vs 1 -> no_decision)
    $majorityTie = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Majority tie?',
        Poll::RULE_MAJORITY,
        ['Left', 'Right'],
        now()->addDay(),
    );
    $vote->execute($fixture['group'], $majorityTie, $majorityTie->options[0], $fixture['creator']);
    $vote->execute($fixture['group'], $majorityTie, $majorityTie->options[1], $fixture['member']);

    // 3. Majority plurality without >50% (2 vs 1 vs 1 -> no_decision)
    $majorityPlurality = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Plurality only?',
        Poll::RULE_MAJORITY,
        ['X', 'Y', 'Z'],
        now()->addDay(),
    );
    $vote->execute($fixture['group'], $majorityPlurality, $majorityPlurality->options[0], $fixture['leader']);
    $vote->execute($fixture['group'], $majorityPlurality, $majorityPlurality->options[0], $fixture['creator']);
    $vote->execute($fixture['group'], $majorityPlurality, $majorityPlurality->options[1], $fixture['member']);
    $vote->execute($fixture['group'], $majorityPlurality, $majorityPlurality->options[2], $fixture['thirdMember']);

    // 4. Zero votes (no_decision)
    $zeroVotes = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Zero votes?',
        Poll::RULE_MAJORITY,
        ['Yes', 'No'],
        now()->addDay(),
    );

    // 5. Unanimous winner (2 vs 0 -> winner)
    $unanimousWinner = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Unanimous winner?',
        Poll::RULE_UNANIMOUS,
        ['Agree', 'Disagree'],
        now()->addDay(),
    );
    $vote->execute($fixture['group'], $unanimousWinner, $unanimousWinner->options[0], $fixture['creator']);
    $vote->execute($fixture['group'], $unanimousWinner, $unanimousWinner->options[0], $fixture['member']);

    // 6. Unanimous split (1 vs 1 -> no_decision)
    $unanimousSplit = $createPoll->execute(
        $fixture['group'],
        $fixture['creator'],
        'Unanimous split?',
        Poll::RULE_UNANIMOUS,
        ['Approve', 'Reject'],
        now()->addDay(),
    );
    $vote->execute($fixture['group'], $unanimousSplit, $unanimousSplit->options[0], $fixture['creator']);
    $vote->execute($fixture['group'], $unanimousSplit, $unanimousSplit->options[1], $fixture['member']);

    foreach ([$majorityWinner, $majorityTie, $majorityPlurality, $zeroVotes, $unanimousWinner, $unanimousSplit] as $poll) {
        $this->actingAs($fixture['leader'])
            ->post(route('groups.polls.close', [$fixture['group'], $poll]))
            ->assertRedirect();
    }

    $this->actingAs($fixture['member'])
        ->get(route('groups.polls.index', $fixture['group']))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (
            $majorityWinner,
            $majorityTie,
            $majorityPlurality,
            $zeroVotes,
            $unanimousWinner,
            $unanimousSplit,
        ) {
            $page->component('polls/index', false)->has('group')->has('polls');
            $polls = collect($page->toArray()['props']['polls'])->keyBy('id');

            $mw = $polls[$majorityWinner->id];
            expect($mw['total_votes'])->toBe(3)
                ->and($mw['outcome'])->toBe(Poll::OUTCOME_WINNER)
                ->and($mw['winning_option_id'])->toBe($majorityWinner->options[0]->id)
                ->and($mw['options'][0]['votes_count'])->toBe(2)
                ->and($mw['options'][1]['votes_count'])->toBe(1);

            $mt = $polls[$majorityTie->id];
            expect($mt['total_votes'])->toBe(2)
                ->and($mt['outcome'])->toBe(Poll::OUTCOME_NO_DECISION)
                ->and($mt['winning_option_id'])->toBeNull();

            $mp = $polls[$majorityPlurality->id];
            expect($mp['total_votes'])->toBe(4)
                ->and($mp['outcome'])->toBe(Poll::OUTCOME_NO_DECISION)
                ->and($mp['winning_option_id'])->toBeNull();

            $zv = $polls[$zeroVotes->id];
            expect($zv['total_votes'])->toBe(0)
                ->and($zv['outcome'])->toBe(Poll::OUTCOME_NO_DECISION)
                ->and($zv['winning_option_id'])->toBeNull();

            $uw = $polls[$unanimousWinner->id];
            expect($uw['total_votes'])->toBe(2)
                ->and($uw['outcome'])->toBe(Poll::OUTCOME_WINNER)
                ->and($uw['winning_option_id'])->toBe($unanimousWinner->options[0]->id);

            $us = $polls[$unanimousSplit->id];
            expect($us['total_votes'])->toBe(2)
                ->and($us['outcome'])->toBe(Poll::OUTCOME_NO_DECISION)
                ->and($us['winning_option_id'])->toBeNull();
        });
});

test('cancelling a poll hides results and blocks future votes', function () {
    $fixture = makePollFixture();
    $poll = app(CreatePollAction::class)->execute(
        $fixture['group'],
        $fixture['creator'],
        'Cancelled poll?',
        Poll::RULE_MAJORITY,
        ['Yes', 'No'],
        now()->addDay(),
    );

    app(CastPollVoteAction::class)->execute($fixture['group'], $poll, $poll->options[0], $fixture['member']);

    $this->actingAs($fixture['creator'])
        ->post(route('groups.polls.cancel', [$fixture['group'], $poll]))
        ->assertRedirect();

    $this->actingAs($fixture['thirdMember'])
        ->post(route('groups.polls.vote', [$fixture['group'], $poll]), [
            'poll_option_id' => $poll->options[1]->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'This poll is no longer accepting votes.');

    $this->actingAs($fixture['member'])
        ->get(route('groups.polls.index', $fixture['group']))
        ->assertOk()
        ->assertInertia(function (Assert $page) {
            $page->component('polls/index', false)->has('group')->has('polls');
            $data = $page->toArray()['props']['polls'][0];
            expect($data['status'])->toBe(Poll::STATUS_CANCELLED)
                ->and($data)->not->toHaveKeys(['total_votes', 'outcome', 'winning_option_id']);

            foreach ($data['options'] as $option) {
                expect($option)->not->toHaveKey('votes_count');
            }
        });
});

test('expired poll cannot be voted on and persists as closed on vote attempt or read', function () {
    $fixture = makePollFixture();
    $poll = Poll::create([
        'group_id' => $fixture['group']->id,
        'created_by' => $fixture['creator']->id,
        'question' => 'Expired on vote?',
        'rule' => Poll::RULE_MAJORITY,
        'status' => Poll::STATUS_OPEN,
        'closes_at' => now()->subMinutes(5),
    ]);
    $option = $poll->options()->create(['label' => 'Yes']);
    $poll->options()->create(['label' => 'No']);

    $this->actingAs($fixture['member'])
        ->post(route('groups.polls.vote', [$fixture['group'], $poll]), [
            'poll_option_id' => $option->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'This poll has closed and can no longer accept votes.');

    expect($poll->fresh()->isClosed())->toBeTrue()
        ->and($poll->fresh()->closed_at)->not->toBeNull()
        ->and(PollVote::count())->toBe(0);

    $expiredOnRead = Poll::create([
        'group_id' => $fixture['group']->id,
        'created_by' => $fixture['creator']->id,
        'question' => 'Expired on read?',
        'rule' => Poll::RULE_MAJORITY,
        'status' => Poll::STATUS_OPEN,
        'closes_at' => now()->subMinutes(10),
    ]);
    $expiredOnRead->options()->create(['label' => 'Alpha']);
    $expiredOnRead->options()->create(['label' => 'Beta']);

    $this->actingAs($fixture['member'])
        ->get(route('groups.polls.index', $fixture['group']))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($expiredOnRead) {
            $page->component('polls/index', false)->has('group')->has('polls');
            $data = collect($page->toArray()['props']['polls'])->firstWhere('id', $expiredOnRead->id);
            expect($data['status'])->toBe(Poll::STATUS_CLOSED)
                ->and($data['total_votes'])->toBe(0)
                ->and($data['outcome'])->toBe(Poll::OUTCOME_NO_DECISION);
        });

    expect($expiredOnRead->fresh()->isClosed())->toBeTrue();
});

test('deleting a voter user sets poll_votes.user_id to null while keeping tally intact', function () {
    $fixture = makePollFixture();
    $poll = app(CreatePollAction::class)->execute(
        $fixture['group'],
        $fixture['creator'],
        'Keep tallies?',
        Poll::RULE_MAJORITY,
        ['Yes', 'No'],
        now()->addDay(),
    );

    app(CastPollVoteAction::class)->execute($fixture['group'], $poll, $poll->options[0], $fixture['member']);
    app(CastPollVoteAction::class)->execute($fixture['group'], $poll, $poll->options[0], $fixture['thirdMember']);

    $fixture['member']->delete();

    $votes = PollVote::where('poll_id', $poll->id)->get();
    expect($votes)->toHaveCount(2)
        ->and($votes->whereNull('user_id'))->toHaveCount(1);

    $this->actingAs($fixture['creator'])
        ->post(route('groups.polls.close', [$fixture['group'], $poll]))
        ->assertRedirect();

    $this->actingAs($fixture['leader'])
        ->get(route('groups.polls.index', $fixture['group']))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($poll) {
            $page->component('polls/index', false)->has('group')->has('polls');
            $data = $page->toArray()['props']['polls'][0];
            expect($data['total_votes'])->toBe(2)
                ->and($data['outcome'])->toBe(Poll::OUTCOME_WINNER)
                ->and($data['winning_option_id'])->toBe($poll->options[0]->id)
                ->and($data['options'][0]['votes_count'])->toBe(2);
        });
});

test('database check constraints reject invalid poll rule and status values', function () {
    $fixture = makePollFixture();

    expect(fn () => DB::table('polls')->insert([
        'group_id' => $fixture['group']->id,
        'created_by' => $fixture['creator']->id,
        'question' => 'Invalid rule',
        'rule' => 'invalid_rule',
        'status' => Poll::STATUS_OPEN,
        'closes_at' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('polls')->insert([
        'group_id' => $fixture['group']->id,
        'created_by' => $fixture['creator']->id,
        'question' => 'Invalid status',
        'rule' => Poll::RULE_MAJORITY,
        'status' => 'invalid_status',
        'closes_at' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
