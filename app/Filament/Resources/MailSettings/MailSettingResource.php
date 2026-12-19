<?php

namespace App\Filament\Resources\MailSettings;

use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\MailSettings\Pages\CreateMailSetting;
use App\Filament\Resources\MailSettings\Pages\EditMailSetting;
use App\Filament\Resources\MailSettings\Pages\ListMailSettings;
use App\Filament\Tables\MobileSummary;
use App\Models\Company;
use App\Models\MailSetting;
use BackedEnum;
use Closure;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MailSettingResource extends Resource
{
    use ResolvesActor;

    protected static ?string $model = MailSetting::class;

    protected static ?string $slug = 'smtp';

    protected static ?string $modelLabel = 'SMTP-Zugang';

    protected static ?string $pluralModelLabel = 'SMTP-Zugänge';

    protected static ?string $navigationLabel = 'E-Mail-Versand';

    protected static ?int $navigationSort = 40;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('company');
        $actor = static::actor();

        return $actor->isSuperAdmin() ? $query : $query->where('company_id', $actor->company_id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Zuordnung'))
                ->description(__('Ohne Firma gilt der Zugang für die ganze Plattform, z. B. für Anmeldelinks. Ein Firmenzugang wird für E-Mails an die Benutzer dieser Firma verwendet.'))
                ->visible(fn (): bool => static::actor()->isSuperAdmin())
                ->schema([
                    Select::make('company_id')
                        ->label(__('Firma'))
                        ->placeholder(__('Plattform (global)'))
                        ->options(fn () => Company::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->disabledOn('edit')
                        ->rules([
                            fn (?MailSetting $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                $exists = MailSetting::query()
                                    ->when(blank($value), fn (Builder $q) => $q->whereNull('company_id'), fn (Builder $q) => $q->where('company_id', $value))
                                    ->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey()))
                                    ->exists();
                                if ($exists) {
                                    $fail(__('Für diese Zuordnung gibt es schon einen SMTP-Zugang.'));
                                }
                            },
                        ]),
                ]),
            Section::make(__('Server'))->columns(3)->schema([
                TextInput::make('host')->label(__('Server'))->required()->maxLength(255)->columnSpan(2),
                TextInput::make('port')->label(__('Port'))->required()->integer()->minValue(1)->maxValue(65535)->default(587),
                Select::make('encryption')
                    ->label(__('Verschlüsselung'))
                    ->options(['tls' => 'STARTTLS (meist Port 587)', 'ssl' => 'SSL/TLS (meist Port 465)'])
                    ->placeholder(__('Keine'))
                    ->in(MailSetting::ENCRYPTIONS)
                    ->default('tls'),
                TextInput::make('username')->label(__('Benutzername'))->maxLength(255),
                TextInput::make('password')
                    ->label(__('Passwort'))
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->helperText(fn (?MailSetting $record): ?string => $record ? __('Leer lassen, um das gespeicherte Passwort zu behalten.') : null)
                    ->dehydrated(fn (?string $state): bool => filled($state)),
            ]),
            Section::make(__('Absender'))->columns(2)->schema([
                TextInput::make('from_address')->label(__('Absender-Adresse'))->email()->required()->maxLength(255),
                TextInput::make('from_name')->label(__('Absender-Name'))->maxLength(255),
                Toggle::make('is_active')->label(__('Aktiv'))->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                MobileSummary::make(
                    __('E-Mail-Versand'),
                    fn (MailSetting $record): string => $record->company->name ?? __('Plattform (global)'),
                    fn (MailSetting $record): array => [
                        $record->host,
                        $record->from_address,
                        $record->is_active ? null : __('inaktiv'),
                    ],
                ),
                TextColumn::make('company.name')
                    ->label(__('Firma'))
                    ->placeholder(__('Plattform (global)'))
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('host')->label(__('Server'))->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('from_address')->label(__('Absender'))->visibleFrom(MobileSummary::BREAKPOINT),
                IconColumn::make('is_active')->label(__('Aktiv'))->boolean()->visibleFrom(MobileSummary::BREAKPOINT),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMailSettings::route('/'),
            'create' => CreateMailSetting::route('/neu'),
            'edit' => EditMailSetting::route('/{record}/bearbeiten'),
        ];
    }
}
