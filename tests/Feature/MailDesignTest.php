<?php

use App\Mail\InvitationConfirmMail;
use App\Mail\InvitationMail;
use App\Mail\InvitationReceivedMail;
use App\Mail\InvitationRequestedMail;
use App\Mail\MagicLinkMail;
use App\Mail\TestMail;
use Illuminate\Mail\Mailable;

dataset('mails', [
    'login link' => fn () => new MagicLinkMail('Erika', 'https://klarschiff.example.com/anmelden/link/abc', 15),
    'invitation' => fn () => new InvitationMail('Erika', 'https://klarschiff.example.com/einladung/abc', 7),
    'invitation confirmation' => fn () => new InvitationConfirmMail('Erika', 'https://klarschiff.example.com/einladung/bestaetigen/abc', 7),
    'invitation received' => fn () => new InvitationReceivedMail('Erika', 'Max Mustermann'),
    'invitation request' => fn () => new InvitationRequestedMail('Max', 'Erika Mustermann', 'https://klarschiff.example.com/admin/einladungen'),
    'test mail' => fn () => new TestMail,
]);

it('uses the app colors, German texts and no images', function (Mailable $mail) {
    $html = $mail->render();

    expect($html)
        ->toContain('#102c40', '#f7fafc', 'Moin', 'Alle Rechte vorbehalten.')
        ->not->toContain('#18181b')
        ->not->toContain('<img')
        ->not->toContain('All rights reserved');

    // Navy header bar with white name and lime check mark, as on the login page.
    expect($html)
        ->toMatch('/<td class="header"[^>]*background-color: #102c40/')
        ->toMatch('/<a href="[^"]*"[^>]*color: #ffffff[^>]*><span class="header-check"[^>]*color: #dbff00/');

    $mail->assertSeeInText('Alle Rechte vorbehalten.');
})->with('mails');
