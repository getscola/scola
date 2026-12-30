<?php

namespace App\Http\Controllers\Access;

use App\Actions\Access\CreateAccessRequestAction;
use App\Actions\Access\DecideAccessRequestAction;
use App\Actions\Access\RevokeAccessRequestAction;
use App\Exceptions\Access\AccessRequestActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Access\DecideAccessRequestRequest;
use App\Http\Requests\Access\RevokeAccessRequestRequest;
use App\Http\Requests\Access\StoreAccessRequestRequest;
use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Queries\Access\AccessRequestListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AccessRequestController extends Controller
{
    public function index(Request $request, Group $group, AccessRequestListQuery $query): Response
    {
        Gate::authorize('viewAny', [AccessRequest::class, $group]);

        return Inertia::render('access-requests/index', $query->forGroup(
            $group,
            $request->user(),
            $request->only(['status']),
        ));
    }

    public function storeForTask(
        StoreAccessRequestRequest $request,
        Group $group,
        Task $task,
        CreateAccessRequestAction $action,
    ): RedirectResponse {
        try {
            $action->forTask($group, $task, $request->user(), $request->validated('reason'));
        } catch (AccessRequestActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Access request submitted.');
    }

    public function storeForRole(
        StoreAccessRequestRequest $request,
        Group $group,
        GroupRole $role,
        CreateAccessRequestAction $action,
    ): RedirectResponse {
        try {
            $action->forRole($group, $role, $request->user(), $request->validated('reason'));
        } catch (AccessRequestActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Access request submitted.');
    }

    public function decide(
        DecideAccessRequestRequest $request,
        Group $group,
        AccessRequest $accessRequest,
        DecideAccessRequestAction $action,
    ): RedirectResponse {
        try {
            $action->execute($group, $accessRequest, $request->user(), $request->validated('status'));
        } catch (AccessRequestActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = $request->validated('status') === AccessRequest::STATUS_APPROVED
            ? 'Access request approved.'
            : 'Access request denied.';

        return back()->with('success', $message);
    }

    public function revoke(
        RevokeAccessRequestRequest $request,
        Group $group,
        AccessRequest $accessRequest,
        RevokeAccessRequestAction $action,
    ): RedirectResponse {
        try {
            $action->execute($group, $accessRequest, $request->user());
        } catch (AccessRequestActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Access request revoked.');
    }
}
