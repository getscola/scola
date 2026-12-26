<?php

namespace App\Actions\Groups;

use App\Exceptions\Groups\GroupActionException;
use App\Models\Group;
use App\Models\GroupInvitation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CreateGroupInviteAction
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const MAX_CODE_ATTEMPTS = 5;

    /**
     * Create an expiring invite code for an active group.
     *
     * @throws GroupActionException When the group is archived or a unique code cannot be allocated.
     */
    public function execute(Group $group, int $expirationHours = 72): GroupInvitation
    {
        return DB::transaction(function () use ($group, $expirationHours): GroupInvitation {
            // Lock the group row so a concurrent last-member leave cannot archive it mid-creation.
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived()) {
                throw new GroupActionException('Cannot create invites for an archived group.');
            }

            for ($attempt = 0; $attempt < self::MAX_CODE_ATTEMPTS; $attempt++) {
                try {
                    return GroupInvitation::create([
                        'group_id' => $lockedGroup->id,
                        'code' => $this->generateUniqueCode(),
                        'expires_at' => now()->addHours($expirationHours),
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Retry on the rare race where another transaction claims the same code first.
                }
            }

            throw new GroupActionException('Unable to generate a unique invite code. Please try again.');
        });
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
