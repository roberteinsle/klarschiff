<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Mail\DeletionRequestMail;
use App\Models\ActivityLog;
use App\Models\ChecklistItem;
use App\Models\Company;
use App\Models\Property;
use App\Models\Shift;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\Auth\ImpersonationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->withoutDefer();
    Mail::fake();
    Storage::fake(config('klarschiff.avatars.disk'));

    $this->company = Company::factory()->create();
    $this->admin = User::factory()->for($this->company)->companyAdmin()->create(['email' => 'vermieter@example.com']);
    $this->superAdmin = User::factory()->superAdmin()->create(['email' => 'betreiber@example.com']);
    $this->cleaner = User::factory()->for($this->company)->cleaner()->create([
        'name' => 'Erika Mustermann',
        'email' => 'erika@example.com',
        'phone' => '030 123456',
    ]);
});

describe('asking for deletion', function () {
    it('needs a login', function (string $method) {
        $this->call($method, '/konto/loeschen')->assertRedirect();

        expect($this->cleaner->fresh()->deletion_requested_at)->toBeNull();
    })->with(['GET', 'POST', 'DELETE']);

    it('notes the request once and mails the admins of the company', function () {
        User::factory()->for(Company::factory())->companyAdmin()->create(['email' => 'fremd@example.com']);
        User::factory()->for($this->company)->companyAdmin()->inactive()->create(['email' => 'inaktiv@example.com']);
        $this->actingAs($this->cleaner);

        $this->get('/konto/loeschen')->assertOk()->assertSee('Löschung anfragen');
        $this->post('/konto/loeschen')->assertRedirect('/konto/loeschen');
        $this->post('/konto/loeschen')->assertRedirect('/konto/loeschen');
        $this->get('/konto/loeschen')->assertSee('Löschung angefragt')->assertSee('Anfrage zurücknehmen');

        expect($this->cleaner->fresh()->deletion_requested_at)->not->toBeNull();
        Mail::assertSentCount(1);
        Mail::assertSent(DeletionRequestMail::class, fn (DeletionRequestMail $mail): bool => $mail->hasTo('vermieter@example.com')
            && str_ends_with($mail->url, '/admin/benutzer/'.$this->cleaner->id.'/bearbeiten'));
    });

    it('asks the platform admins for a company admin and for a cleaner without admin', function () {
        $this->actingAs($this->admin)->post('/konto/loeschen')->assertRedirect();
        $this->admin->forceFill(['is_active' => false])->save();
        $this->actingAs($this->cleaner)->post('/konto/loeschen')->assertRedirect();

        Mail::assertSentCount(2);
        Mail::assertSent(DeletionRequestMail::class, fn (DeletionRequestMail $mail): bool => $mail->hasTo('betreiber@example.com'));
        Mail::assertNotSent(DeletionRequestMail::class, fn (DeletionRequestMail $mail): bool => $mail->hasTo('vermieter@example.com'));
    });

    it('can be withdrawn', function () {
        $this->cleaner->forceFill(['deletion_requested_at' => now()])->save();

        $this->actingAs($this->cleaner)->delete('/konto/loeschen')->assertRedirect('/konto/loeschen');

        expect($this->cleaner->fresh()->deletion_requested_at)->toBeNull();
    });

    it('is not offered to platform admins', function () {
        $this->actingAs($this->superAdmin);

        $this->get('/konto/loeschen')->assertNotFound();
        $this->post('/konto/loeschen')->assertNotFound();
        expect(fn () => app(AccountDeletionService::class)->request($this->superAdmin))->toThrow(AuthorizationException::class);
    });

    it('is blocked while an admin acts as the person', function () {
        $this->actingAs($this->cleaner)->withSession([ImpersonationService::SESSION_KEY => $this->admin->id]);

        $this->post('/konto/loeschen')->assertForbidden();
        expect($this->cleaner->fresh()->deletion_requested_at)->toBeNull();
    });

    it('limits the requests per day', function () {
        $this->actingAs($this->cleaner);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/konto/loeschen')->assertRedirect();
            $this->delete('/konto/loeschen')->assertRedirect();
        }

        $this->post('/konto/loeschen')->assertTooManyRequests();
        Mail::assertSentCount(5);
    });

    it('keeps the request when the mail fails', function () {
        Mail::shouldReceive('mailer')->andThrow(new RuntimeException('smtp down'));

        $this->actingAs($this->cleaner)->post('/konto/loeschen')->assertRedirect('/konto/loeschen');

        expect($this->cleaner->fresh()->deletion_requested_at)->not->toBeNull();
    });

    it('shows and filters requests in the user list', function () {
        $this->cleaner->forceFill(['deletion_requested_at' => now()])->save();
        $this->actingAs($this->admin);

        Livewire::test(ListUsers::class)
            ->filterTable('deletion_requested')
            ->assertCanSeeTableRecords([$this->cleaner])
            ->assertSee('Löschung angefragt am')
            ->assertCanNotSeeTableRecords([$this->admin]);
    });
});

describe('deleting an account', function () {
    it('removes personal data from the log and every picture of the person', function () {
        $disk = Storage::disk(config('klarschiff.avatars.disk'));
        foreach (['avatars/alt.png', 'avatars/neu.png', 'avatars/andere.png'] as $path) {
            $disk->put($path, 'x');
        }
        $this->cleaner->update(['avatar_path' => 'avatars/alt.png']);
        $this->cleaner->update(['avatar_path' => 'avatars/neu.png', 'email' => 'erika.neu@example.com']);
        $this->admin->update(['avatar_path' => 'avatars/andere.png']);

        $this->actingAs($this->admin);
        app(ImpersonationService::class)->start($this->admin, $this->cleaner);
        app(ImpersonationService::class)->stop();
        $entries = ActivityLog::query()->where('subject_type', $this->cleaner->getMorphClass())->where('subject_id', $this->cleaner->id)->count();

        Livewire::actingAs($this->admin)
            ->test(EditUser::class, ['record' => $this->cleaner->getRouteKey()])
            ->mountAction('delete')
            ->assertMountedActionModalSee('auch aus dem Protokoll')
            ->callMountedAction();

        $logs = ActivityLog::query()->where('subject_type', $this->cleaner->getMorphClass())->where('subject_id', $this->cleaner->id)->get();

        expect(User::query()->find($this->cleaner->id))->toBeNull()
            ->and($logs)->toHaveCount($entries + 1)
            ->and($logs->toJson())->not->toContain('Erika')->not->toContain('erika')->not->toContain('030 123456')->not->toContain('avatars/')
            ->and($disk->exists('avatars/alt.png'))->toBeFalse()
            ->and($disk->exists('avatars/neu.png'))->toBeFalse()
            ->and($disk->exists('avatars/andere.png'))->toBeTrue();
    });

    it('leaves the log of everyone else alone', function () {
        $this->cleaner->delete();

        $log = ActivityLog::query()->where('subject_type', $this->admin->getMorphClass())->where('subject_id', $this->admin->id)->sole();

        expect($log->getAttribute('changes')['email'])->toBe('vermieter@example.com');
    });

    it('never deletes files outside the picture folder', function () {
        $disk = Storage::disk(config('klarschiff.avatars.disk'));
        $disk->put('checklists/photos/1/bad.jpg', 'x');
        $this->cleaner->forceFill(['avatar_path' => 'checklists/photos/1/bad.jpg'])->save();

        $this->cleaner->delete();

        expect($disk->exists('checklists/photos/1/bad.jpg'))->toBeTrue();
    });
});

describe('deleting shifts and properties', function () {
    beforeEach(function () {
        $this->disk = Storage::fake(config('klarschiff.checklists.disk'));
        $this->property = Property::factory()->for($this->company)->create();
        $this->shift = Shift::factory()->forProperty($this->property)->create();
        $this->other = Shift::factory()->forProperty(Property::factory()->for($this->company)->create())->create();
        $this->photo = "checklists/photos/{$this->shift->id}/bad.jpg";
        $this->otherPhoto = "checklists/photos/{$this->other->id}/bad.jpg";
        $this->disk->put($this->photo, 'x');
        $this->disk->put($this->otherPhoto, 'x');
    });

    it('deletes the photo files of a deleted shift only', function () {
        $this->shift->delete();

        expect($this->disk->exists($this->photo))->toBeFalse()
            ->and($this->disk->exists($this->otherPhoto))->toBeTrue();
    });

    it('deletes shift and reference photos with the property', function () {
        $this->disk->put('checklists/reference/soll.jpg', 'x');
        $this->disk->put('checklists/reference/andere.jpg', 'x');
        ChecklistItem::factory()->forProperty($this->property)->create()->forceFill(['reference_photo_path' => 'checklists/reference/soll.jpg'])->save();

        $this->property->delete();

        expect(Shift::query()->find($this->shift->id))->toBeNull()
            ->and($this->disk->exists($this->photo))->toBeFalse()
            ->and($this->disk->exists('checklists/reference/soll.jpg'))->toBeFalse()
            ->and($this->disk->exists('checklists/reference/andere.jpg'))->toBeTrue()
            ->and($this->disk->exists($this->otherPhoto))->toBeTrue();
    });
});
