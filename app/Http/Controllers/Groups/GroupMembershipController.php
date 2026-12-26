<?php

namespace App\Http\Controllers\Groups;

use App\Actions\Groups\JoinGroupByCodeAction;
use App\Actions\Groups\LeaveGroupAction;
use App\Actions\Groups\RemoveGroupMemberAction;
use App\Exceptions\Groups\GroupActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Groups\JoinGroupRequest;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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

    public function leave(Request $request, Group $group, LeaveGroupAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('view', $group), 404);
        Gate::authorize('leave', $group);

        try {
            $archived = $action->execute($group, $request->user());
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $archived
            ? 'You left the group. Since you were the last member, the group has been archived.'
            : "You left {$group->name}.";

        return redirect()
            ->route('groups.index')
            ->with('success', $message);
    }

    public function destroy(
        Request $request,
        Group $group,
        User $member,
        RemoveGroupMemberAction $action,
    ): RedirectResponse {
        abort_unless($request->user()->can('view', $group), 404);
        Gate::authorize('removeMember', $group);

        try {
            $action->execute($group, $request->user(), $member);
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$member->name} has been removed from the group.");
    }
}
