<?php

namespace App\Services\Notifications;

use App\Jobs\SendScolaAlertEmailJob;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\User;
use App\Notifications\ScolaAlertNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class NotificationDispatcher
{
    /**
     * Dispatch an in-app notification and best-effort email alert after commit.
     *
     * Email delivery failures are caught and logged so they never roll back or
     * block the database notification or the originating transaction.
     *
     * @param  iterable<int, User|int|null>|User|int|null  $recipients
     */
    public function dispatch(
        iterable|User|int|null $recipients,
        string $eventType,
        string $message,
        string $targetUrl,
        ?User $excludeActor = null,
        ?string $emailSubject = null,
    ): void {
        $recipientIds = $this->normalizeRecipientIds($recipients, $excludeActor?->id);

        if ($recipientIds === []) {
            return;
        }

        DB::afterCommit(function () use ($recipientIds, $eventType, $message, $targetUrl, $emailSubject): void {
            $users = User::query()
                ->whereIn('id', $recipientIds)
                ->get(['id', 'name', 'email']);

            $subject = $emailSubject ?? $this->defaultSubject($eventType);

            foreach ($users as $recipient) {
                $recipient->notify(new ScolaAlertNotification(
                    eventType: $eventType,
                    message: $message,
                    targetUrl: $targetUrl,
                ));

                $this->enqueueEmailSafely($recipient, $eventType, $subject, $message, $targetUrl);
            }
        });
    }

    /**
     * Collect the Group Leader and optional Role Leader user IDs.
     *
     * @return list<int>
     */
    public function groupAndRoleLeaderIds(Group $group, ?int $roleId = null): array
    {
        $ids = [(int) $group->leader_user_id];

        if ($roleId !== null) {
            $roleLeaderId = GroupRole::query()
                ->where('group_id', $group->id)
                ->whereKey($roleId)
                ->value('leader_user_id');

            if ($roleLeaderId !== null) {
                $ids[] = (int) $roleLeaderId;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  iterable<int, User|int|null>|User|int|null  $recipients
     * @return list<int>
     */
    private function normalizeRecipientIds(iterable|User|int|null $recipients, ?int $excludeUserId): array
    {
        $items = is_iterable($recipients) ? $recipients : [$recipients];
        $ids = [];

        foreach ($items as $item) {
            $id = match (true) {
                $item instanceof User => (int) $item->id,
                is_int($item) => $item,
                default => null,
            };

            if ($id === null || $id <= 0) {
                continue;
            }

            if ($excludeUserId !== null && $id === $excludeUserId) {
                continue;
            }

            $ids[$id] = $id;
        }

        return array_values($ids);
    }

    private function enqueueEmailSafely(
        User $recipient,
        string $eventType,
        string $subject,
        string $message,
        string $targetUrl,
    ): void {
        try {
            SendScolaAlertEmailJob::dispatch(
                recipientUserId: (int) $recipient->id,
                eventType: $eventType,
                subject: $subject,
                message: $message,
                targetUrl: $targetUrl,
            );
        } catch (Throwable $exception) {
            Log::warning('Failed to enqueue notification email.', [
                'event_type' => $eventType,
                'recipient_user_id' => $recipient->id,
                'exception' => $exception::class,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function defaultSubject(string $eventType): string
    {
        return 'Scola: '.Str::headline($eventType);
    }
}
