<?php

namespace App\Queries\Groups;

use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupRole;
use App\Models\User;

class GroupWorkspaceQuery
{
    /**
     * @return array<string, mixed>
     */
    public function forGroup(Group $group, bool $includeInvites = false): array
    {
        $members = $group->members()
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.email', 'users.messenger_url'])
            ->map(fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'messenger_url' => $member->messenger_url,
                'is_leader' => (int) $group->leader_user_id === (int) $member->id,
            ])
            ->values()
            ->all();

        $payload = [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
                'created_at' => $group->created_at?->toIso8601String(),
            ],
            'members' => $members,
        ];

        if ($includeInvites) {
            $payload['invites'] = $group->invitations()
                ->usable()
                ->latest()
                ->get()
                ->map(fn (GroupInvitation $invite): array => [
                    'id' => $invite->id,
                    'code' => $invite->code,
                    'expires_at' => $invite->expires_at->toIso8601String(),
                    'invite_url' => route('invites.show', $invite->code),
                ])
                ->values()
                ->all();

            $payload['roles'] = $group->roles()
                ->with(['leader:id,name,email', 'memberships:id,role_id,user_id'])
                ->orderBy('name')
                ->get()
                ->map(fn (GroupRole $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'leader_user_id' => $role->leader_user_id,
                    'leader' => $role->leader !== null ? [
                        'id' => $role->leader->id,
                        'name' => $role->leader->name,
                        'email' => $role->leader->email,
                    ] : null,
                    'member_ids' => $role->memberships
                        ->pluck('user_id')
                        ->map(fn (int|string $id): int => (int) $id)
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all();
        }

        return $payload;
    }
}
