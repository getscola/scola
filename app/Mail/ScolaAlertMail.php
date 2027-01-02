<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ScolaAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $alertSubject,
        public readonly string $alertMessage,
        public readonly string $targetUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->alertSubject,
        );
    }

    public function content(): Content
    {
        $html = sprintf(
            '<p>%s</p><p><a href="%s">Open in Scola</a></p>',
            e($this->alertMessage),
            e($this->targetUrl),
        );

        return new Content(
            htmlString: $html,
        );
    }
}
