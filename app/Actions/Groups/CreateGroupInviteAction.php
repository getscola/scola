<?php

namespace App\Actions\Groups;

use App\Exceptions\Groups\GroupActionException;
use App\Models\Group;
use App\Models\GroupInvitation;

class CreateGroupInviteAction
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function execute(Group $group, int $expirationHours = 72): GroupInvitation
    {
        if ($group->isArchived()) {
            throw new GroupActionException('Cannot create invites for an archived group.');
        }

        return GroupInvitation::create([
            'group_id' => $group->id,
            'code' => $this->generateUniqueCode(),
            'expires_at' => now()->addHours($expirationHours),
        ]);
    }

    private function generateUniqueCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::ALPHABET[random_int(0, $maxIndex)];
            }
        } while (GroupInvitation::where('code', $code)->exists());

        return $code;
    }
}
