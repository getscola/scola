<?php

namespace App\Http\Controllers\Groups;

use App\Actions\Groups\TransferGroupLeadershipAction;
use App\Exceptions\Groups\GroupActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Groups\TransferGroupLeadershipRequest;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class GroupLeadershipController extends Controller
{
    public function store(
        TransferGroupLeadershipRequest $request,
        Group $group,
        TransferGroupLeadershipAction $action,
    ): RedirectResponse {
        abort_unless($request->user()->can('view', $group), 404);
        Gate::authorize('transferLeadership', $group);

        $newLeader = User::findOrFail((int) $request->validated('user_id'));

        try {
            $action->execute($group, $request->user(), $newLeader);
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Group leadership transferred to {$newLeader->name}.");
    }
}
