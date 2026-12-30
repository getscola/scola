<?php

namespace App\Http\Controllers\Decisions;

use App\Actions\Decisions\CancelPollAction;
use App\Actions\Decisions\CastPollVoteAction;
use App\Actions\Decisions\ClosePollAction;
use App\Actions\Decisions\CreatePollAction;
use App\Actions\Decisions\FinalizeExpiredPollsAction;
use App\Exceptions\Decisions\PollActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Decisions\StorePollRequest;
use App\Http\Requests\Decisions\VotePollRequest;
use App\Models\Group;
use App\Models\Poll;
use App\Models\PollOption;
use App\Queries\Decisions\PollListQuery;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PollController extends Controller
{
    public function index(
        Request $request,
        Group $group,
        FinalizeExpiredPollsAction $finalizeExpiredPolls,
        PollListQuery $query,
    ): Response {
        Gate::authorize('viewAny', [Poll::class, $group]);

        $finalizeExpiredPolls->execute($group);

        return Inertia::render('polls/index', $query->forGroup($group, $request->user()));
    }

    public function store(
        StorePollRequest $request,
        Group $group,
        CreatePollAction $action,
    ): RedirectResponse {
        try {
            $action->execute(
                $group,
                $request->user(),
                (string) $request->validated('question'),
                (string) $request->validated('rule'),
                $request->validated('options'),
                Carbon::parse((string) $request->validated('closes_at')),
            );
        } catch (PollActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Poll created.');
    }

    public function vote(
        VotePollRequest $request,
        Group $group,
        Poll $poll,
        CastPollVoteAction $action,
    ): RedirectResponse {
        $option = PollOption::query()->findOrFail($request->validated('poll_option_id'));

        try {
            $action->execute($group, $poll, $option, $request->user());
        } catch (PollActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Vote recorded.');
    }

    public function close(
        Request $request,
        Group $group,
        Poll $poll,
        ClosePollAction $action,
    ): RedirectResponse {
        Gate::authorize('close', $poll);

        try {
            $action->execute($group, $poll, $request->user());
        } catch (PollActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Poll closed.');
    }

    public function cancel(
        Request $request,
        Group $group,
        Poll $poll,
        CancelPollAction $action,
    ): RedirectResponse {
        Gate::authorize('cancel', $poll);

        try {
            $action->execute($group, $poll, $request->user());
        } catch (PollActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Poll cancelled.');
    }
}
