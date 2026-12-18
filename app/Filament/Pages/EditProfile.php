<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Rules\UniqueUserEmail;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * Profile without password fields: login works via passkey or e-mail link.
 */
class EditProfile extends BaseEditProfile
{
    protected static ?string $slug = 'profil';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('avatar_path')
                ->label(__('Profilbild'))
                ->avatar()
                ->image()
                ->imageEditor()
                ->disk(config('klarschiff.avatars.disk'))
                ->directory(config('klarschiff.avatars.directory'))
                ->visibility('private')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize((int) config('klarschiff.avatars.max_kb')),
            $this->getNameFormComponent(),
            TextInput::make('email')
                ->label(__('E-Mail'))
                ->email()
                ->required()
                ->maxLength(255)
                ->rule(fn (): UniqueUserEmail => new UniqueUserEmail($this->getUser() instanceof User ? $this->getUser() : null))
                ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : User::normalizeEmail($state)),
            TextInput::make('phone')
                ->label(__('Telefon'))
                ->tel()
                ->maxLength(50),
        ]);
    }

    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            Action::make('passkeys')
                ->label(__('Passkeys verwalten'))
                ->url(route('passkeys.index'))
                ->color('gray'),
        ];
    }
}
