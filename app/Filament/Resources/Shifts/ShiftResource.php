<?php

namespace App\Filament\Resources\Shifts;

use App\Enums\ShiftStatus;
use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\Shifts\Pages\CreateShift;
use App\Filament\Resources\Shifts\Pages\EditShift;
use App\Filament\Resources\Shifts\Pages\ListShifts;
use App\Filament\Resources\Shifts\RelationManagers\ChecklistItemsRelationManager;
use App\Filament\Tables\MobileSummary;
use App\Models\Property;
use App\Models\Shift;
use App\Services\ShiftService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ShiftResource extends Resource
{
    use ResolvesActor;

    protected static ?string $model = Shift::class;

    protected static ?string $slug = 'schichten';

    protected static ?string $modelLabel = 'Schicht';

    protected static ?string $pluralModelLabel = 'Schichten';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function getEloquentQuery(): Builder
    {
        $query = static::withChecklistProgress(parent::getEloquentQuery()->with(['cleaner', 'company']));
        $actor = static::actor();

        return $actor->isSuperAdmin() ? $query : $query->where('company_id', $actor->company_id);
    }

    /**
     * Properties the actor may plan shifts for. Inactive ones only if the shift already uses them.
     *
     * @return Collection<int, string>
     */
    public static function propertyOptions(?Shift $record): Collection
    {
        $actor = static::actor();

        return Property::query()
            ->with('company')
            ->when(! $actor->isSuperAdmin(), fn (Builder $q) => $q->where('company_id', $actor->company_id))
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($record, fn (Builder $q) => $q->orWhereKey($record->property_id)))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Property $p): array => [
                $p->id => $actor->isSuperAdmin() ? $p->company->name.' · '.$p->name : $p->name,
            ]);
    }

    /**
     * Active cleaners who work in the chosen property.
     *
     * @return Collection<int|string, string>
     */
    public static function cleanerOptions(mixed $propertyId, ?Shift $record): Collection
    {
        if (blank($propertyId)) {
            return collect();
        }

        $actor = static::actor();
        $property = Property::query()
            ->whereKey((int) $propertyId)
            ->when(! $actor->isSuperAdmin(), fn (Builder $q) => $q->where('company_id', $actor->company_id))
            ->first();

        if ($property === null) {
            return collect();
        }

        $options = $property->cleaners()->where('is_active', true)->orderBy('name')->pluck('name', 'id');

        if ($record?->cleaner && $record->property_id === $property->id) {
            $options->put($record->cleaner->id, $record->cleaner->name);
        }

        return $options;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Schicht'))
                ->description(fn (?Shift $record): ?string => $record?->isCancelled()
                    ? __('Abgesagt am :date. Hol die Schicht zurück, um sie zu ändern.', ['date' => $record->cancelled_at?->timezone(Shift::TIMEZONE)->format('d.m.Y, H:i')])
                        .($record->cancellation_reason ? ' '.__('Grund: :reason', ['reason' => $record->cancellation_reason]) : '')
                    : null)
                ->disabled(fn (?Shift $record): bool => (bool) $record?->isCancelled())
                ->columns(3)
                ->schema([
                    Select::make('property_id')
                        ->label(__('Mietobjekt'))
                        ->options(fn (?Shift $record) => static::propertyOptions($record))
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('cleaner_id', null))
                        ->columnSpanFull(),
                    DatePicker::make('date')
                        ->label(__('Datum'))
                        ->required()
                        ->native(false)
                        ->displayFormat('D, d.m.Y')
                        ->firstDayOfWeek(1),
                    TimePicker::make('start_time')
                        ->label(__('Beginn'))
                        ->seconds(false)
                        ->required(),
                    TimePicker::make('end_time')
                        ->label(__('Ende'))
                        ->seconds(false)
                        ->required()
                        ->after('start_time'),
                    Select::make('cleaner_id')
                        ->label(__('Reinigungskraft'))
                        ->placeholder(__('Offen: jede zuständige Reinigungskraft kann übernehmen'))
                        ->helperText(__('Leer lassen, damit eine Reinigungskraft die Schicht am Handy übernimmt.'))
                        ->options(fn (Get $get, ?Shift $record) => static::cleanerOptions($get('property_id'), $record))
                        ->columnSpanFull(),
                    Textarea::make('notes')
                        ->label(__('Hinweise'))
                        ->placeholder(__('z. B. Gästewechsel, Anreise 16:00, Kinderbett aufbauen'))
                        ->maxLength(2000)
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                MobileSummary::make(
                    __('Schicht'),
                    fn (Shift $record): string => $record->localStart()->translatedFormat('D, d.m.').' · '.$record->timeLabel(),
                    fn (Shift $record): array => [
                        $record->property->name,
                        static::actor()->isSuperAdmin() ? $record->company->name : null,
                        $record->cleaner->name ?? __('noch niemand'),
                        static::checklistLabel($record) === '–' ? null : __('Checkliste: :state', ['state' => static::checklistLabel($record)]),
                    ],
                ),
                TextColumn::make('starts_at')
                    ->label(__('Datum'))
                    ->dateTime('D, d.m.Y', timezone: Shift::TIMEZONE)
                    ->sortable()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('time')
                    ->label(__('Zeit'))
                    ->state(fn (Shift $record): string => $record->timeLabel())
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('property.name')
                    ->label(__('Mietobjekt'))
                    ->searchable()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('company.name')
                    ->label(__('Firma'))
                    ->visible(fn (): bool => static::actor()->isSuperAdmin())
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('cleaner.name')
                    ->label(__('Reinigungskraft'))
                    ->placeholder(__('noch niemand'))
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge(),
                TextColumn::make('checklist')
                    ->label(__('Checkliste'))
                    ->state(fn (Shift $record): string => static::checklistLabel($record))
                    ->badge()
                    ->color(fn (Shift $record): string => (int) $record->getAttribute('defect_items_count') > 0 ? 'danger' : ($record->isCompleted() ? 'ready' : 'gray'))
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('notes')
                    ->label(__('Hinweise'))
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom(MobileSummary::BREAKPOINT),
            ])
            ->defaultSort('starts_at')
            ->filters([
                Filter::make('upcoming')
                    ->label(__('Nur kommende Schichten'))
                    ->toggle()
                    ->default()
                    ->query(fn (Builder $query) => $query->where('ends_at', '>', now())),
                Filter::make('unfinished')
                    ->label(__('Nur vorbei ohne Abschluss'))
                    ->toggle()
                    ->query(fn (Builder $query) => $query
                        ->where('status', '!=', ShiftStatus::Cancelled)
                        ->where('ends_at', '<=', now())
                        ->whereNull('completed_at')),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(ShiftStatus::class),
                SelectFilter::make('property_id')
                    ->label(__('Mietobjekt'))
                    ->options(fn () => static::propertyOptions(null)),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->visible(fn (Shift $record): bool => ! $record->isCancelled()),
                    static::cancelAction(),
                    static::reopenAction(),
                    static::deleteAction(),
                ]),
            ]);
    }

    /**
     * Loads what checklistLabel() needs: the shift's own counts and the size of
     * the property's current checklist.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function withChecklistProgress(Builder $query): Builder
    {
        return $query
            ->with(['property' => fn ($q) => $q->withCount('checklistItems')])
            ->withCount([
                'checklistItems',
                'checklistItems as checked_items_count' => fn (Builder $q) => $q->whereNotNull('checked_at'),
                'checklistItems as progress_items_count' => fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNotNull('checked_at')->orWhereNotNull('photo_path')),
                'checklistItems as defect_items_count' => fn (Builder $q) => $q->whereNotNull('defect_reported_at'),
            ]);
    }

    /**
     * Progress of the checklist. Until the cleaner ticks a point or takes a photo,
     * the shift's copy still follows the property's checklist (ChecklistService::start),
     * so the total is the property's current number of points.
     */
    public static function checklistLabel(Shift $record): string
    {
        $defects = (int) $record->getAttribute('defect_items_count');
        $suffix = $defects > 0 ? ' · '.trans_choice(':count Mangel|:count Mängel', $defects, ['count' => $defects]) : '';

        if ($record->isCompleted()) {
            return __('Bereit').$suffix;
        }

        $total = (int) ($record->getAttribute('progress_items_count') > 0
            ? $record->getAttribute('checklist_items_count')
            : $record->property->getAttribute('checklist_items_count'));

        if ($total === 0) {
            return '–';
        }

        return __(':done von :total', ['done' => (int) $record->getAttribute('checked_items_count'), 'total' => $total]).$suffix;
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalHeading(__('Schicht löschen?'))
            ->modalDescription(fn (Shift $record): string => implode(' ', array_filter([
                $record->property->name.', '.$record->dayLabel().', '.$record->timeLabel().'.',
                $record->checklistItems()->exists() ? __('Häkchen, Mängel und Fotos dieser Schicht werden mit gelöscht.') : null,
                __('Das lässt sich nicht rückgängig machen.'),
                $record->isCancelled() || $record->isCompleted() ? null : __('Fällt die Reinigung nur aus, sag die Schicht besser ab.'),
            ])))
            ->modalSubmitActionLabel(__('Schicht löschen'));
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label(__('Absagen'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Shift $record): bool => ! $record->isCancelled() && static::actor()->can('update', $record))
            ->requiresConfirmation()
            ->modalHeading(__('Schicht absagen'))
            ->modalDescription(__('Die Schicht bleibt sichtbar und ist als abgesagt markiert. Du kannst sie später zurückholen.'))
            ->schema([
                Textarea::make('reason')
                    ->label(__('Grund (optional)'))
                    ->placeholder(__('z. B. Buchung storniert, Gast nicht angereist'))
                    ->maxLength(500),
            ])
            ->action(function (Shift $record, array $data): void {
                app(ShiftService::class)->cancel(static::actor(), $record, $data['reason'] ?? null);
                Notification::make()->title(__('Schicht abgesagt'))->success()->send();
            });
    }

    public static function reopenAction(): Action
    {
        return Action::make('reopen')
            ->label(__('Zurückholen'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->visible(fn (Shift $record): bool => $record->isCancelled() && static::actor()->can('update', $record))
            ->requiresConfirmation()
            ->modalHeading(__('Schicht zurückholen'))
            ->action(function (Shift $record): void {
                app(ShiftService::class)->reopen(static::actor(), $record);
                Notification::make()->title(__('Schicht ist wieder geplant'))->success()->send();
            });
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
            'index' => ListShifts::route('/'),
            'create' => CreateShift::route('/neu'),
            'edit' => EditShift::route('/{record}/bearbeiten'),
        ];
    }
}
