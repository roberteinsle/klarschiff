<?php

use App\Enums\InvitationStatus;
use App\Enums\RegistrationMode;
use App\Filament\Resources\InvitationRequests\InvitationRequestResource;
use App\Filament\Resources\InvitationRequests\Pages\ListInvitationRequests;
use App\Mail\InvitationMail;
use App\Models\ActivityLog;
use App\Models\InvitationRequest;
use App\Models\User;
use App\Services\Registration\InvitationService;
use App\Services\Registration\RegistrationSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    config(['app.url' => 'https://klarschiff.example.com']);
    $this->admin = User::factory()->superAdmin()->create();
    $this->request = InvitationRequest::factory()->create(['email' => 'erika@example.com', 'message' => "Vom Sommerfest.\n<b>Gruß</b>"]);
});

it('is for platform admins only', function (string $role) {
    $user = User::factory()->{$role}()->create();
    $this->actingAs($user)->get('/admin/einladungen')->assertForbidden();

    $service = app(InvitationService::class);
    expect(fn () => $service->invite($user, $this->request))->toThrow(AuthorizationException::class)
        ->and(fn () => $service->decline($user, $this->request))->toThrow(AuthorizationException::class)
        ->and(fn () => $service->delete($user, $this->request))->toThrow(AuthorizationException::class)
        ->and(fn () => app(RegistrationSettings::class)->save($user, ['mode' => 'open']))->toThrow(AuthorizationException::class);
    Mail::assertNothingSent();
})->with(['companyAdmin', 'cleaner']);

it('lists requests and counts the open ones in the menu', function () {
    InvitationRequest::factory()->declined()->create();
    InvitationRequest::factory()->unconfirmed(str_repeat('a', 64))->create(['email' => 'unbestaetigt@example.com']);
    $this->actingAs($this->admin)->get('/admin/einladungen')->assertOk()->assertSee('erika@example.com')->assertDontSee('unbestaetigt@example.com')->assertSee('Nur mit Einladung');
    expect(InvitationRequestResource::getNavigationBadge())->toBe('1');
});

it('shows all details of a request', function () {
    Livewire::actingAs($this->admin)->test(ListInvitationRequests::class)
        ->mountTableAction('view', $this->request)
        ->assertMountedActionModalSee(['Vom Sommerfest.', '<b>Gruß</b>', 'Woher kennen wir uns?', 'Einladung senden', 'Ablehnen']);
});

it('sends the invitation to the given address and logs it without personal data', function () {
    Livewire::actingAs($this->admin)->test(ListInvitationRequests::class)
        ->callTableAction('invite', $this->request)
        ->assertNotified('Einladung gesendet');

    $url = null;
    Mail::assertSent(InvitationMail::class, function (InvitationMail $mail) use (&$url) {
        $url = $mail->url;

        return $mail->hasTo('erika@example.com');
    });
    expect($url)->toMatch('#^https://klarschiff\.example\.com/einladung/[0-9a-f]{64}$#');

    $this->request->refresh();
    expect($this->request->status)->toBe(InvitationStatus::Invited)
        ->and($this->request->token_hash)->toBe(hash('sha256', substr((string) $url, -64)))
        ->and($this->request->expires_at->isSameDay(now()->addDays(7)))->toBeTrue();

    $log = ActivityLog::query()->where('event', 'invited')->sole();
    expect($log->user_id)->toBe($this->admin->id)->and($log->toJson())->not->toContain('erika@example.com');
});

it('replaces the link when sent again', function () {
    $service = app(InvitationService::class);
    $service->invite($this->admin, $this->request);
    $first = $this->request->token_hash;
    $service->invite($this->admin, $this->request);

    expect($this->request->refresh()->token_hash)->not->toBe($first);
});

it('declines without a mail and can still invite later', function () {
    Livewire::actingAs($this->admin)->test(ListInvitationRequests::class)
        ->callTableAction('decline', $this->request)
        ->assertNotified('Anfrage abgelehnt');
    expect($this->request->refresh()->status)->toBe(InvitationStatus::Declined);
    Mail::assertNothingSent();

    expect(app(InvitationService::class)->invite($this->admin, $this->request))->toBeTrue();
});

it('does not invite an address that already has an account', function () {
    User::factory()->create(['email' => 'erika@example.com']);

    Livewire::actingAs($this->admin)->test(ListInvitationRequests::class)
        ->callTableAction('invite', $this->request)
        ->assertNotified('Zu dieser E-Mail-Adresse gibt es schon ein Konto.');
    Mail::assertNothingSent();
});

it('says so when the mail fails and keeps the invitation', function () {
    $mailer = Mockery::mock(Mailer::class);
    $mailer->shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));
    Mail::shouldReceive('mailer')->andReturn($mailer);

    Livewire::actingAs($this->admin)->test(ListInvitationRequests::class)
        ->callTableAction('invite', $this->request)
        ->assertNotified('Die E-Mail ging nicht raus');
    expect($this->request->refresh()->status)->toBe(InvitationStatus::Invited);
});

it('cannot invite or decline an unconfirmed request', function () {
    $request = InvitationRequest::factory()->unconfirmed(str_repeat('a', 64))->create();
    $service = app(InvitationService::class);

    expect(fn () => $service->invite($this->admin, $request))->toThrow(AuthorizationException::class)
        ->and(fn () => $service->decline($this->admin, $request))->toThrow(AuthorizationException::class);
});

it('deletes a request on demand', function () {
    Livewire::actingAs($this->admin)->test(ListInvitationRequests::class)->callTableAction('delete', $this->request);
    expect(InvitationRequest::query()->count())->toBe(0);
});

it('changes the registration mode and the name in the question', function () {
    Livewire::actingAs($this->admin)->test(ListInvitationRequests::class)
        ->callAction('settings', ['mode' => 'closed', 'inviter_name' => ' Max ', 'inviter_last_name' => ' Mustermann '])
        ->assertHasNoActionErrors();

    $settings = app(RegistrationSettings::class);
    expect($settings->mode())->toBe(RegistrationMode::Closed)->and($settings->question())->toBe('Woher kennst du Max?')
        ->and($settings->inviterFullName())->toBe('Max Mustermann');
});
