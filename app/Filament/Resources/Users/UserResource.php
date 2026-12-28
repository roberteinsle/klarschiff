<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Tables\MobileSummary;
use App\Models\Company;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Rules\UniqueUserEmail;
use App\Services\Auth\ImpersonationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    use ResolvesActor;

    protected static ?string $model = User::class;

    protected static ?string $slug = 'benutzer';

    protected static ?string $modelLabel = 'Benutzer';

    protected static ?string $pluralModelLabel = 'Benutzer';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 30;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('company');
        $actor = static::actor();

        return $actor->isSuperAdmin() ? $query : $query->where('company_id', $actor->company_id);
    }

    protected static function selectedRole(Get $get): ?UserRole
    {
        $role = $get('role');

        return $role instanceof UserRole ? $role : UserRole::tryFrom((string) $role);
    }

    protected static function companyIdFor(Get $get, ?User $record): ?int
    {
        $actor = static::actor();
        if (! $actor->isSuperAdmin()) {
            return $actor->company_id;
        }
        $id = $get('company_id') ?? $record?->company_id;

        return blank($id) ? null : (int) $id;
    }

    /**
     * Role and company are locked when editing yourself or when a company admin edits.
     */
    protected static function canChangeRole(?User $record): bool
    {
        $actor = static::actor();

        return $actor->isSuperAdmin() && ! $actor->is($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Profil'))->columns(2)->schema([
                FileUpload::make('avatar_path')
                    ->label(__('Profilbild'))
                    ->avatar()
                    ->image()
                    ->imageEditor()
                    ->disk(config('klarschiff.avatars.disk'))
                    ->directory(config('klarschiff.avatars.directory'))
                    ->visibility('private')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize((int) config('klarschiff.avatars.max_kb'))
                    ->columnSpanFull(),
                TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                TextInput::make('email')
                    ->label(__('E-Mail'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->rule(fn (?User $record): UniqueUserEmail => new UniqueUserEmail($record))
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : User::normalizeEmail($state)),
                TextInput::make('phone')->label(__('Telefon'))->tel()->maxLength(50),
            ]),
            Section::make(__('Rolle und Zugang'))->columns(2)->schema([
                Select::make('role')
                    ->label(__('Rolle'))
                    ->options(fn (?User $record): array => collect(
                        static::canChangeRole($record) || $record === null
                            ? UserPolicy::assignableRoles(static::actor())
                            : [$record->role],
                    )->mapWithKeys(fn (UserRole $role) => [$role->value => $role->getLabel()])->all())
                    ->default(UserRole::Cleaner->value)
                    ->required()
                    ->live()
                    ->disabled(fn (?User $record): bool => $record !== null && ! static::canChangeRole($record)),
                Select::make('company_id')
                    ->label(__('Firma'))
                    ->options(fn () => Company::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(fn (Get $get): bool => static::selectedRole($get) !== UserRole::SuperAdmin)
                    ->live()
                    ->visible(fn (Get $get): bool => static::actor()->isSuperAdmin() && static::selectedRole($get) !== UserRole::SuperAdmin)
                    ->disabled(fn (?User $record): bool => $record !== null && ! static::canChangeRole($record)),
                Toggle::make('is_active')
                    ->label(__('Aktiv'))
                    ->helperText(__('Inaktive Benutzer können sich nicht anmelden.'))
                    ->default(true)
                    ->disabled(fn (?User $record): bool => static::actor()->is($record)),
            ]),
            Section::make(__('Mietobjekte'))
                ->description(__('Für welche Mietobjekte ist diese Reinigungskraft zuständig?'))
                ->visible(fn (Get $get): bool => static::selectedRole($get) === UserRole::Cleaner)
                ->schema([
                    Toggle::make('assigned_to_all_properties')
                        ->label(__('Alle Mietobjekte der Firma, auch künftige'))
                        ->live(),
                    Select::make('properties')
                        ->label(__('Einzelne Mietobjekte'))
                        ->multiple()
                        ->preload()
                        ->relationship(
                            'properties',
                            'name',
                            modifyQueryUsing: fn (Builder $query, Get $get, ?User $record) => $query
                                ->where('properties.company_id', static::companyIdFor($get, $record) ?? 0),
                        )
                        ->visible(fn (Get $get): bool => ! $get('assigned_to_all_properties')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->state(fn (User $record): string => filament()->getUserAvatarUrl($record))
                    ->grow(false),
                MobileSummary::make(
                    __('Benutzer'),
                    fn (User $record): string => $record->name,
                    fn (User $record): array => [
                        $record->role->getLabel(),
                        static::actor()->isSuperAdmin() ? $record->company?->name : null,
                        $record->email,
                        $record->is_active ? null : __('inaktiv'),
                        $record->deletion_requested_at === null ? null : __('Löschung angefragt'),
                    ],
                ),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->description(fn (User $record): ?string => $record->deletion_requested_at === null ? null : __('Löschung angefragt am :date', [
                        'date' => $record->deletion_requested_at->timezone('Europe/Berlin')->format('d.m.Y'),
                    ]))
                    ->searchable()
                    ->sortable()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('email')->label(__('E-Mail'))->searchable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('phone')->label(__('Telefon'))->toggleable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('role')->label(__('Rolle'))->badge()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('company.name')
                    ->label(__('Firma'))
                    ->sortable()
                    ->visible(fn (): bool => static::actor()->isSuperAdmin())
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                IconColumn::make('is_active')->label(__('Aktiv'))->boolean()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('last_login_at')
                    ->label(__('Zuletzt angemeldet'))
                    ->dateTime('d.m.Y H:i', timezone: 'Europe/Berlin')
                    ->toggleable()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
            ])
            ->defaultSort('name')
            ->filters([
                Filter::make('deletion_requested')
                    ->label(__('Löschung angefragt'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('deletion_requested_at')),
                SelectFilter::make('role')
                    ->label(__('Rolle'))
                    ->options(UserRole::class),
                SelectFilter::make('company_id')
                    ->label(__('Firma'))
                    ->relationship('company', 'name')
                    ->visible(fn (): bool => static::actor()->isSuperAdmin()),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('impersonate')
                        ->label(__('Anmelden als'))
                        ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
                        ->visible(fn (User $record): bool => app(ImpersonationService::class)->canImpersonate(static::actor(), $record))
                        ->action(function (User $record) {
                            app(ImpersonationService::class)->start(static::actor(), $record);

                            return redirect()->to($record->homeUrl());
                        }),
                    EditAction::make(),
                    static::deleteAction(),
                ]),
            ]);
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalHeading(fn (User $record): string => __('„:name“ löschen?', ['name' => $record->name]))
            ->modalDescription(function (User $record): string {
                $upcoming = $record->upcomingAssignedShifts()->count();

                return implode(' ', array_filter([
                    $upcoming > 0 ? trans_choice(':count kommende Schicht ist danach wieder offen.|:count kommende Schichten sind danach wieder offen.', $upcoming) : null,
                    $record->isCleaner() ? __('In früheren Schichten steht der Name nicht mehr.') : null,
                    __('Name, E-Mail, Telefon und Profilbild verschwinden auch aus dem Protokoll.'),
                    __('Das lässt sich nicht rückgängig machen.'),
                    $record->is_active ? __('Soll sich die Person nur nicht mehr anmelden, bearbeite sie und schalte „Aktiv“ aus.') : null,
                ]));
            })
            ->modalSubmitActionLabel(__('Benutzer löschen'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/neu'),
            'edit' => EditUser::route('/{record}/bearbeiten'),
        ];
    }
}
