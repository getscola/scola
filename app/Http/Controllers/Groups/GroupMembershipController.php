<?php

namespace App\Http\Controllers\Groups;

use App\Actions\Groups\JoinGroupByCodeAction;
use App\Exceptions\Groups\GroupActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Groups\JoinGroupRequest;
use Illuminate\Http\RedirectResponse;

class GroupMembershipController extends Controller
{
    public function joinByCode(JoinGroupRequest $request, JoinGroupByCodeAction $action): RedirectResponse
    {
        try {
            $group = $action->execute($request->user(), $request->validated('code'));
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('groups.show', $group)
            ->with('success', "Joined {$group->name}.");
    }
}
