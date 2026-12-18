<?php

namespace App\Filament\Resources\MailSettings\Pages;

use App\Filament\Resources\MailSettings\MailSettingResource;
use App\Mail\TestMail;
use App\Models\MailSetting;
use App\Models\User;
use App\Services\Mail\MailerResolver;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class EditMailSetting extends EditRecord
{
    protected static string $resource = MailSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label(__('Testmail senden'))
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->action(fn () => $this->sendTestMail()),
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // The assignment of a setting never changes after creation.
        $record->fill(Arr::except($data, ['company_id']))->save();

        return $record;
    }

    public function sendTestMail(): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        /** @var MailSetting $setting */
        $setting = $this->getRecord();

        $this->authorize('update', $setting);

        $key = 'smtp-test:'.$actor->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            Notification::make()->danger()->title(__('Zu viele Versuche. Warte bitte eine Minute.'))->send();

            return;
        }
        RateLimiter::hit($key, 60);

        try {
            app(MailerResolver::class)->mailerForSetting($setting)->to($actor->email)->send(new TestMail);
            Notification::make()->success()->title(__('Testmail an :email gesendet.', ['email' => $actor->email]))->send();
        } catch (Throwable $e) {
            Log::warning('SMTP test failed.', ['mail_setting_id' => $setting->id, 'error' => $e->getMessage()]);
            Notification::make()
                ->danger()
                ->title(__('Die Testmail ist nicht angekommen.'))
                ->body(__('Prüfe Server, Port, Verschlüsselung und Zugangsdaten.'))
                ->send();
        }
    }
}
