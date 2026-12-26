<?php

namespace App\Http\Controllers\Groups;

use App\Actions\Groups\CreateGroupAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Groups\StoreGroupRequest;
use App\Models\Group;
use App\Queries\Groups\GroupWorkspaceQuery;
use App\Queries\Groups\UserGroupsQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(Request $request, UserGroupsQuery $query): Response
    {
        return Inertia::render('groups/index', [
            'my_groups' => $query->forUser($request->user()),
        ]);
    }

    public function store(StoreGroupRequest $request, CreateGroupAction $action): RedirectResponse
    {
        $group = $action->execute($request->user(), $request->validated('name'));

        return redirect()
            ->route('groups.show', $group)
            ->with('success', 'Group created.');
    }

    public function show(Group $group, GroupWorkspaceQuery $query): Response
    {
        return Inertia::render('groups/show', $query->forGroup($group));
    }

    public function settings(Group $group, GroupWorkspaceQuery $query): Response
    {
        Gate::authorize('viewSettings', $group);

        return Inertia::render('groups/settings', $query->forGroup($group, includeInvites: true));
    }
}
