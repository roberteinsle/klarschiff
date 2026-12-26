<?php

namespace App\Filament\Resources\Properties;

use App\Enums\UserRole;
use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Filament\Resources\Properties\RelationManagers\ChecklistItemsRelationManager;
use App\Filament\Tables\MobileSummary;
use App\Models\Company;
use App\Models\Property;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PropertyResource extends Resource
{
    use ResolvesActor;

    protected static ?string $model = Property::class;

    protected static ?string $slug = 'mietobjekte';

    protected static ?string $modelLabel = 'Mietobjekt';

    protected static ?string $pluralModelLabel = 'Mietobjekte';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public static function getEloquentQuery(): Builder
    {
        $query = Property::addCleanersCount(parent::getEloquentQuery()->with('company'))->withCount('checklistItems');
        $actor = static::actor();

        return $actor->isSuperAdmin() ? $query : $query->where('company_id', $actor->company_id);
    }

    /**
     * Company the form works in: chosen by super admins, fixed for company admins.
     */
    public static function formCompanyId(Get $get, ?Property $record): ?int
    {
        $actor = static::actor();

        if (! $actor->isSuperAdmin()) {
            return $actor->company_id;
        }

        $id = $record->company_id ?? $get('company_id');

        return blank($id) ? null : (int) $id;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Mietobjekt'))->columns(2)->schema([
                Select::make('company_id')
                    ->label(__('Firma'))
                    ->options(fn () => Company::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required()
                    ->live()
                    ->disabledOn('edit')
                    ->visible(fn (): bool => static::actor()->isSuperAdmin()),
                TextInput::make('name')->label(__('Name'))->required()->maxLength(255),
                TextInput::make('street')->label(__('Straße und Hausnummer'))->maxLength(255),
                TextInput::make('postal_code')->label(__('PLZ'))->maxLength(20),
                TextInput::make('city')->label(__('Ort'))->maxLength(255),
                Textarea::make('notes')->label(__('Hinweise'))->maxLength(5000)->rows(4)->columnSpanFull(),
                Toggle::make('is_active')->label(__('Aktiv'))->default(true),
            ]),
            Section::make(__('Reinigungskräfte'))
                ->description(__('Reinigungskräfte mit „Alle Mietobjekte“ sind automatisch zuständig und stehen hier nicht.'))
                ->schema([
                    Select::make('assignedCleaners')
                        ->label(__('Zugewiesen'))
                        ->multiple()
                        ->preload()
                        ->relationship(
                            'assignedCleaners',
                            'name',
                            modifyQueryUsing: fn (Builder $query, Get $get, ?Property $record) => $query
                                ->where('users.company_id', static::formCompanyId($get, $record) ?? 0)
                                ->where('users.role', UserRole::Cleaner->value)
                                ->where('users.assigned_to_all_properties', false),
                        ),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                MobileSummary::make(
                    __('Mietobjekt'),
                    fn (Property $record): string => $record->name,
                    fn (Property $record): array => [
                        static::actor()->isSuperAdmin() ? $record->company?->name : null,
                        $record->city,
                        trans_choice(':count Reinigungskraft|:count Reinigungskräfte', (int) $record->getAttribute('cleaners_count')),
                        trans_choice(':count Check|:count Checks', (int) $record->getAttribute('checklist_items_count')),
                        $record->is_active ? null : __('inaktiv'),
                    ],
                ),
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('company.name')
                    ->label(__('Firma'))
                    ->sortable()
                    ->visible(fn (): bool => static::actor()->isSuperAdmin())
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('city')->label(__('Ort'))->searchable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('cleaners_count')->label(__('Reinigungskräfte'))->numeric()->sortable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('checklist_items_count')->label(__('Checks'))->numeric()->sortable()->visibleFrom(MobileSummary::BREAKPOINT),
                IconColumn::make('is_active')->label(__('Aktiv'))->boolean()->visibleFrom(MobileSummary::BREAKPOINT),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('company_id')
                    ->label(__('Firma'))
                    ->relationship('company', 'name')
                    ->visible(fn (): bool => static::actor()->isSuperAdmin()),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    static::deleteAction(),
                ]),
            ]);
    }

    /**
     * Deleting a property takes its shifts with it, so the dialog says how many.
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalHeading(fn (Property $record): string => __('„:name“ löschen?', ['name' => $record->name]))
            ->modalDescription(function (Property $record): string {
                $shifts = $record->shifts()->count();
                $items = $record->checklistItems()->count();
                $lost = array_filter([
                    $shifts > 0 ? trans_choice(':count Schicht samt Häkchen, Mängeln und Fotos|:count Schichten samt Häkchen, Mängeln und Fotos', $shifts) : null,
                    $items > 0 ? trans_choice('die Checkliste mit :count Punkt|die Checkliste mit :count Punkten', $items) : null,
                ]);

                return implode(' ', array_filter([
                    $lost === [] ? null : __('Mit gelöscht: :lost.', ['lost' => implode(' '.__('und').' ', $lost)]),
                    __('Das lässt sich nicht rückgängig machen.'),
                    $record->is_active ? __('Willst du hier nur keine Schichten mehr planen, bearbeite das Mietobjekt und schalte „Aktiv“ aus.') : null,
                ]));
            })
            ->modalSubmitActionLabel(__('Mietobjekt löschen'));
    }

    public static function getRelations(): array
    {
        return [
            ChecklistItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProperties::route('/'),
            'create' => CreateProperty::route('/neu'),
            'edit' => EditProperty::route('/{record}/bearbeiten'),
        ];
    }
}
