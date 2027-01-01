<?php

namespace App\Filament\Resources\InvitationRequests\Pages;

use App\Enums\RegistrationMode;
use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\InvitationRequests\InvitationRequestResource;
use App\Services\Registration\RegistrationSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListInvitationRequests extends ListRecords
{
    use ResolvesActor;

    protected static string $resource = InvitationRequestResource::class;

    public function getSubheading(): ?string
    {
        return __('Registrierung: :mode', ['mode' => app(RegistrationSettings::class)->mode()->label()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label(__('Registrierung einstellen'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->visible(fn (): bool => static::actor()->isSuperAdmin())
                ->fillForm(fn (RegistrationSettings $settings): array => [
                    'mode' => $settings->mode()->value,
                    'inviter_name' => $settings->inviterName(),
                    'inviter_last_name' => $settings->inviterLastName(),
                ])
                ->schema([
                    Radio::make('mode')
                        ->label(__('Wer kann ein Konto als Vermieter bekommen?'))
                        ->options(collect(RegistrationMode::cases())->mapWithKeys(fn (RegistrationMode $mode): array => [$mode->value => $mode->label()])->all())
                        ->descriptions(collect(RegistrationMode::cases())->mapWithKeys(fn (RegistrationMode $mode): array => [$mode->value => $mode->description()])->all())
                        ->required(),
                    TextInput::make('inviter_name')
                        ->label(__('Dein Vorname'))
                        ->helperText(__('Steht im Formular in der Frage „Woher kennst du …?“. Leer heißt die Frage „Woher kennen wir uns?“.'))
                        ->maxLength(60),
                    TextInput::make('inviter_last_name')
                        ->label(__('Dein Nachname'))
                        ->helperText(__('Steht mit dem Vornamen in der E-Mail nach der Bestätigung: „Du bekommst den Einladungslink, sobald … die Einladung bestätigt hat.“ Ohne Namen heißt es dort „wir“.'))
                        ->maxLength(60),
                ])
                ->modalSubmitActionLabel(__('Speichern'))
                ->action(function (array $data, RegistrationSettings $settings): void {
                    $settings->save(static::actor(), $data);
                })
                ->successNotificationTitle(__('Gespeichert')),
        ];
    }
}
