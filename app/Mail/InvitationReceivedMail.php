<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitationReceivedMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $firstName,
        /** Who decides, from the settings; null if no name is set. */
        public ?string $inviterName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Deine Anfrage bei :app ist angekommen', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation-received');
    }
}
