<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitationMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $firstName,
        public string $url,
        public int $days,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Deine Einladung zu :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation');
    }
}
