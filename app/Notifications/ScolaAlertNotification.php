<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ScolaAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $eventType,
        public readonly string $message,
        public readonly string $targetUrl,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the notification type stored in the database notifications table.
     */
    public function databaseType(object $notifiable): string
    {
        return $this->eventType;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{event_type: string, message: string, target_url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_type' => $this->eventType,
            'message' => $this->message,
            'target_url' => $this->targetUrl,
        ];
    }
}
