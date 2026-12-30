<?php

namespace App\Jobs;

use App\Mail\ScolaAlertMail;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendScolaAlertEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60];

    public function __construct(
        public readonly int $recipientUserId,
        public readonly string $eventType,
        public readonly string $subject,
        public readonly string $message,
        public readonly string $targetUrl,
    ) {}

    public function handle(): void
    {
        $recipient = User::query()->find($this->recipientUserId, ['id', 'email']);

        if ($recipient === null) {
            return;
        }

        Mail::to($recipient->email)->send(new ScolaAlertMail(
            alertSubject: $this->subject,
            alertMessage: $this->message,
            targetUrl: $this->targetUrl,
        ));
    }

    public function failed(Throwable $exception): void
    {
        Log::warning('Failed to deliver notification email.', [
            'event_type' => $this->eventType,
            'recipient_user_id' => $this->recipientUserId,
            'exception' => $exception::class,
            'error' => $exception->getMessage(),
        ]);
    }
}
