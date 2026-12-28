<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class DeletionRequestMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $adminName,
        public string $userName,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Bitte um Löschung eines Kontos in :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.deletion-request');
    }
}
