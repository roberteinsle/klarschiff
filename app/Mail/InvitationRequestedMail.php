<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitationRequestedMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $adminName,
        public string $requesterName,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Neue Anfrage für eine Einladung zu :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation-requested');
    }
}
