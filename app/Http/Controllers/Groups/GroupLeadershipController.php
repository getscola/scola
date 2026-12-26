<?php

namespace App\Http\Controllers\Groups;

use App\Actions\Groups\TransferGroupLeadershipAction;
use App\Exceptions\Groups\GroupActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Groups\TransferGroupLeadershipRequest;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class GroupLeadershipController extends Controller
{
    public function store(
        TransferGroupLeadershipRequest $request,
        Group $group,
        TransferGroupLeadershipAction $action,
    ): RedirectResponse {
        $newLeader = User::find((int) $request->validated('user_id'));

        if ($newLeader === null) {
            return back()->with('error', 'Leadership can only be transferred to an active group member.');
        }

        try {
            $action->execute($group, $request->user(), $newLeader);
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Group leadership transferred to {$newLeader->name}.");
    }
}
