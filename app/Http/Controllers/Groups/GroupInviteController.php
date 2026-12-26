<?php

namespace App\Http\Controllers\Groups;

use App\Actions\Groups\CreateGroupInviteAction;
use App\Actions\Groups\RevokeGroupInviteAction;
use App\Exceptions\Groups\GroupActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Groups\StoreGroupInviteRequest;
use App\Models\Group;
use App\Models\GroupInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GroupInviteController extends Controller
{
    public function show(Request $request, string $code): Response|RedirectResponse
    {
        if (! $request->user()) {
            return redirect()->guest(route('login'));
        }

        $normalized = strtoupper(trim($code));
        $invitation = GroupInvitation::with('group')->where('code', $normalized)->first();
        $group = $invitation?->group;

        $isValid = $invitation !== null
            && $invitation->isUsable()
            && $group !== null
            && ! $group->isArchived();

        return Inertia::render('invites/show', [
            'code' => $normalized,
            'is_valid' => $isValid,
            'error' => $isValid ? null : 'This invite link is invalid, expired, or no longer active.',
            'is_member' => $group ? $group->hasMember($request->user()) : false,
            'group' => $isValid ? [
                'public_id' => $group->public_id,
                'name' => $group->name,
            ] : null,
        ]);
    }

    public function store(StoreGroupInviteRequest $request, Group $group, CreateGroupInviteAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('view', $group), 404);
        Gate::authorize('manageInvites', $group);

        try {
            $hours = (int) ($request->validated('expiration_hours') ?? 72);
            $invite = $action->execute($group, $hours);
        } catch (GroupActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Invite code {$invite->code} created.");
    }

    public function destroy(Request $request, Group $group, GroupInvitation $invite, RevokeGroupInviteAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('view', $group), 404);
        Gate::authorize('manageInvites', $group);

        $action->execute($group, $invite);

        return back()->with('success', 'Invite revoked.');
    }
}
