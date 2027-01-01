<?php

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\MailSetting;
use App\Models\Property;
use App\Models\User;
use App\Services\Mail\MailerResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

it('picks company SMTP before global SMTP before the environment', function () {
    $company = Company::factory()->create();
    $resolver = app(MailerResolver::class);

    expect($resolver->settingFor($company))->toBeNull();

    $global = MailSetting::factory()->create(['host' => 'global.example.com']);
    expect($resolver->settingFor($company)?->is($global))->toBeTrue();

    $own = MailSetting::factory()->create(['host' => 'firma.example.com']);
    $own->forceFill(['company_id' => $company->id])->save();
    expect($resolver->settingFor($company)?->is($own))->toBeTrue();

    $own->update(['is_active' => false]);
    expect($resolver->settingFor($company)?->is($global))->toBeTrue();
});

it('builds SMTP config with the right scheme and sender', function () {
    $setting = MailSetting::factory()->make(['encryption' => 'ssl', 'port' => 465, 'from_name' => 'Ferienhof Muster']);

    $config = app(MailerResolver::class)->toConfig($setting);

    expect($config)->toMatchArray([
        'transport' => 'smtp',
        'scheme' => 'smtps',
        'port' => 465,
        'from' => ['address' => 'noreply@example.com', 'name' => 'Ferienhof Muster'],
    ]);
});

it('never falls back to plain text when encryption is selected', function (?string $encryption, int $port, bool $required) {
    $setting = MailSetting::factory()->create(['encryption' => $encryption, 'port' => $port]);

    $transport = app(MailerResolver::class)->mailerForSetting($setting)->getSymfonyTransport();

    expect($transport)->toBeInstanceOf(EsmtpTransport::class)
        ->and($transport->isTlsRequired())->toBe($required);
})->with([
    'STARTTLS' => ['tls', 587, true],
    'SSL/TLS' => ['ssl', 465, true],
    'none' => [null, 25, false],
]);

it('can require TLS for the mailer from the environment', function (bool $required) {
    config(['mail.mailers.smtp.require_tls' => $required]);

    expect(Mail::mailer('smtp')->getSymfonyTransport()->isTlsRequired())->toBe($required);
})->with([true, false]);

it('stores SMTP passwords encrypted', function () {
    $setting = MailSetting::factory()->create(['password' => 'sehr-geheim']);

    $raw = DB::table('mail_settings')->where('id', $setting->id)->value('password');

    expect($raw)->not->toContain('sehr-geheim')
        ->and($setting->fresh()->password)->toBe('sehr-geheim');
});

it('writes changes to the activity log and masks secrets', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    $property = Property::factory()->create(['name' => 'Seeblick']);
    $property->update(['name' => 'Seeblick Nord']);
    MailSetting::factory()->create(['password' => 'sehr-geheim']);

    $update = ActivityLog::query()->where('subject_type', $property->getMorphClass())->where('event', 'updated')->sole();
    expect($update->changes)->toBe(['name' => 'Seeblick Nord'])
        ->and($update->user_id)->toBe($admin->id)
        ->and($update->company_id)->toBe($property->company_id);

    $mailLog = ActivityLog::query()->where('subject_type', (new MailSetting)->getMorphClass())->sole();
    expect($mailLog->changes['password'])->toBe('***');
    expect(json_encode(ActivityLog::all()->toArray()))->not->toContain('sehr-geheim');
});
