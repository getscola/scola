<?php

namespace App\Http\Controllers\Decisions;

use App\Actions\Decisions\CastElectionVoteAction;
use App\Actions\Decisions\CloseElectionAction;
use App\Actions\Decisions\CreateElectionAction;
use App\Actions\Decisions\FinalizeExpiredElectionsAction;
use App\Actions\Decisions\NominateElectionCandidateAction;
use App\Actions\Decisions\OpenElectionAction;
use App\Actions\Decisions\RespondCandidateConsentAction;
use App\Actions\Decisions\RespondToElectionAction;
use App\Exceptions\Decisions\ElectionActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Decisions\CastElectionVoteRequest;
use App\Http\Requests\Decisions\CloseElectionRequest;
use App\Http\Requests\Decisions\NominateElectionCandidateRequest;
use App\Http\Requests\Decisions\OpenElectionRequest;
use App\Http\Requests\Decisions\RespondCandidateConsentRequest;
use App\Http\Requests\Decisions\RespondToElectionRequest;
use App\Http\Requests\Decisions\StoreElectionRequest;
use App\Models\Election;
use App\Models\Group;
use App\Models\User;
use App\Queries\Decisions\ElectionListQuery;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ElectionController extends Controller
{
    public function index(
        Request $request,
        Group $group,
        FinalizeExpiredElectionsAction $finalizeExpired,
        ElectionListQuery $query,
    ): Response {
        Gate::authorize('viewAny', [Election::class, $group]);

        $finalizeExpired->execute($group);

        return Inertia::render('elections/index', $query->forGroup($group, $request->user()));
    }

    public function store(
        StoreElectionRequest $request,
        Group $group,
        CreateElectionAction $action,
    ): RedirectResponse {
        try {
            $closesAt = CarbonImmutable::parse($request->validated('closes_at'));
            $action->execute($group, $request->user(), $closesAt);
        } catch (ElectionActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Leader election created.');
    }

    public function nominate(
        NominateElectionCandidateRequest $request,
        Group $group,
        Election $election,
        NominateElectionCandidateAction $action,
    ): RedirectResponse {
        try {
            $candidateUser = User::findOrFail($request->validated('user_id'));
            $action->execute($group, $election, $request->user(), $candidateUser);
        } catch (ElectionActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Candidate nominated.');
    }

    public function consent(
        RespondCandidateConsentRequest $request,
        Group $group,
        Election $election,
        RespondCandidateConsentAction $action,
    ): RedirectResponse {
        try {
            $action->execute($group, $election, $request->user(), (bool) $request->validated('consented'));
        } catch (ElectionActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = $request->boolean('consented')
            ? 'Nomination accepted.'
            : 'Nomination declined.';

        return back()->with('success', $message);
    }

    public function open(
        OpenElectionRequest $request,
        Group $group,
        Election $election,
        OpenElectionAction $action,
    ): RedirectResponse {
        try {
            $action->execute($group, $election, $request->user());
        } catch (ElectionActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Election voting opened.');
    }

    public function vote(
        CastElectionVoteRequest $request,
        Group $group,
        Election $election,
        CastElectionVoteAction $action,
    ): RedirectResponse {
        try {
            $action->execute($group, $election, $request->user(), (int) $request->validated('candidate_id'));
        } catch (ElectionActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Your vote has been recorded.');
    }

    public function close(
        CloseElectionRequest $request,
        Group $group,
        Election $election,
        CloseElectionAction $action,
    ): RedirectResponse {
        try {
            $action->execute($group, $election, $request->user());
        } catch (ElectionActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Election closed and votes tallied.');
    }

    public function respond(
        RespondToElectionRequest $request,
        Group $group,
        Election $election,
        RespondToElectionAction $action,
    ): RedirectResponse {
        try {
            $decision = $request->validated('decision');
            $action->execute($group, $election, $request->user(), $decision);
        } catch (ElectionActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = $request->validated('decision') === Election::RESPONSE_ACCEPT
            ? 'Election result accepted.'
            : 'Election result declined.';

        return back()->with('success', $message);
    }
}
