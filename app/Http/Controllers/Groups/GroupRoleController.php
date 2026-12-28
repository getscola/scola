<?php

namespace App\Http\Controllers\Groups;

use App\Actions\Groups\CreateGroupRoleAction;
use App\Actions\Groups\DeleteGroupRoleAction;
use App\Actions\Groups\SyncGroupRoleMembersAction;
use App\Actions\Groups\UpdateGroupRoleAction;
use App\Exceptions\Groups\GroupActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Groups\StoreGroupRoleRequest;
use App\Http\Requests\Groups\SyncGroupRoleMembersRequest;
use App\Http\Requests\Groups\UpdateGroupRoleRequest;
use App\Models\Group;
use App\Models\GroupRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class GroupRoleController extends Controller
{
    public function store(StoreGroupRoleRequest $request, Group $group, CreateGroupRoleAction $action): RedirectResponse
    {
        try {
            $role = $action->execute($group, (string) $request->validated('name'));
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Role {$role->name} created.");
    }

    public function update(UpdateGroupRoleRequest $request, Group $group, GroupRole $role, UpdateGroupRoleAction $action): RedirectResponse
    {
        try {
            $updated = $action->execute($role, (string) $request->validated('name'));
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Role renamed to {$updated->name}.");
    }

    public function destroy(Group $group, GroupRole $role, DeleteGroupRoleAction $action): RedirectResponse
    {
        Gate::authorize('manage', [GroupRole::class, $group]);

        try {
            $action->execute($role);
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Role deleted.');
    }

    public function syncMembers(SyncGroupRoleMembersRequest $request, Group $group, GroupRole $role, SyncGroupRoleMembersAction $action): RedirectResponse
    {
        $leaderUserId = $request->validated('leader_user_id');

        try {
            $action->execute(
                $role,
                $request->validated('member_ids'),
                $leaderUserId !== null ? (int) $leaderUserId : null,
            );
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Role members updated.');
    }
}
