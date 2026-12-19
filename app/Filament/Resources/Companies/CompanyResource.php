<?php

namespace App\Filament\Resources\Companies;

use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Tables\MobileSummary;
use App\Models\Company;
use BackedEnum;
use Filament\Actions\EditAction;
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

class CompanyResource extends Resource
{
    use ResolvesActor;

    protected static ?string $model = Company::class;

    protected static ?string $slug = 'firmen';

    protected static ?string $modelLabel = 'Firma';

    protected static ?string $pluralModelLabel = 'Firmen';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public static function getNavigationLabel(): string
    {
        return static::actor()->isSuperAdmin() ? __('Firmen') : __('Meine Firma');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->withCount(['properties', 'users']);
        $actor = static::actor();

        return $actor->isSuperAdmin() ? $query : $query->whereKey($actor->company_id);
    }

    public static function form(Schema $schema): Schema
    {
        $isSuperAdmin = fn (): bool => static::actor()->isSuperAdmin();

        return $schema->components([
            Section::make(__('Firma'))->columns(2)->schema([
                TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                TextInput::make('slug')
                    ->label(__('Kurzname'))
                    ->helperText(__('Kleinbuchstaben, Ziffern und Bindestriche. Wird später in Adressen verwendet.'))
                    ->required()
                    ->maxLength(100)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true)
                    ->visible($isSuperAdmin),
                TextInput::make('email')->label(__('E-Mail'))->email()->maxLength(255),
                TextInput::make('phone')->label(__('Telefon'))->tel()->maxLength(50),
            ]),
            Section::make(__('Anschrift'))->columns(3)->schema([
                TextInput::make('street')->label(__('Straße und Hausnummer'))->maxLength(255)->columnSpan(3),
                TextInput::make('postal_code')->label(__('PLZ'))->maxLength(20),
                TextInput::make('city')->label(__('Ort'))->maxLength(255)->columnSpan(2),
            ]),
            Toggle::make('is_active')
                ->label(__('Aktiv'))
                ->helperText(__('Benutzer inaktiver Firmen können sich nicht anmelden.'))
                ->default(true)
                ->visible($isSuperAdmin),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                MobileSummary::make(
                    __('Firma'),
                    fn (Company $record): string => $record->name,
                    fn (Company $record): array => [
                        $record->city,
                        trans_choice(':count Mietobjekt|:count Mietobjekte', (int) $record->getAttribute('properties_count')),
                        trans_choice(':count Benutzer|:count Benutzer', (int) $record->getAttribute('users_count')),
                        $record->is_active ? null : __('inaktiv'),
                    ],
                ),
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('city')->label(__('Ort'))->searchable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('properties_count')->label(__('Mietobjekte'))->numeric()->sortable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('users_count')->label(__('Benutzer'))->numeric()->sortable()->visibleFrom(MobileSummary::BREAKPOINT),
                IconColumn::make('is_active')->label(__('Aktiv'))->boolean()->visibleFrom(MobileSummary::BREAKPOINT),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/neu'),
            'edit' => EditCompany::route('/{record}/bearbeiten'),
        ];
    }
}
