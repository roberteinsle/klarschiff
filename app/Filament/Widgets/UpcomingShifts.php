<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\Shifts\ShiftResource;
use App\Filament\Tables\MobileSummary;
use App\Models\Shift;
use App\Services\ShiftStatistics;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Planned shifts of the next days on the admin dashboard, soonest first.
 */
class UpcomingShifts extends TableWidget
{
    use ResolvesActor;

    protected static ?int $sort = -9;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return static::actor()->can('viewAny', Shift::class);
    }

    public function table(Table $table): Table
    {
        $isSuperAdmin = static::actor()->isSuperAdmin();

        return $table
            ->heading(__('Nächste Schichten'))
            ->description(__('Die kommenden :days Tage, ohne abgesagte Schichten', ['days' => ShiftStatistics::UPCOMING_DAYS]))
            ->query(fn () => app(ShiftStatistics::class)->upcoming(static::actor())->with(['property', 'cleaner', 'company'])
                ->withCount(['checklistItems', 'checklistItems as checked_items_count' => fn (Builder $q) => $q->whereNotNull('checked_at')]))
            ->columns([
                MobileSummary::make(
                    __('Schicht'),
                    fn (Shift $record): string => $record->dayLabel().' · '.$record->timeLabel(),
                    fn (Shift $record): array => [
                        $record->property->name,
                        $isSuperAdmin ? $record->company->name : null,
                        $record->cleaner->name ?? __('noch niemand'),
                    ],
                ),
                TextColumn::make('day')
                    ->label(__('Tag'))
                    ->state(fn (Shift $record): string => $record->dayLabel())
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('time')
                    ->label(__('Zeit'))
                    ->state(fn (Shift $record): string => $record->timeLabel())
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('property.name')
                    ->label(__('Mietobjekt'))
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('company.name')
                    ->label(__('Firma'))
                    ->visible($isSuperAdmin)
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('cleaner.name')
                    ->label(__('Reinigungskraft'))
                    ->placeholder(__('noch niemand'))
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge(),
                TextColumn::make('progress')
                    ->label(__('Checkliste'))
                    ->state(fn (Shift $record): string => match (true) {
                        $record->isCompleted() => __('Bereit'),
                        $record->checklist_started_at !== null => __(':done von :total', ['done' => $record->getAttribute('checked_items_count'), 'total' => $record->getAttribute('checklist_items_count')]),
                        default => '–',
                    })
                    ->badge()
                    ->color(fn (Shift $record): string => $record->isCompleted() ? 'success' : 'gray')
                    ->visibleFrom(MobileSummary::BREAKPOINT),
            ])
            ->recordUrl(fn (Shift $record): ?string => static::actor()->can('update', $record) && ! $record->isCancelled()
                ? ShiftResource::getUrl('edit', ['record' => $record])
                : null)
            ->paginated([10])
            ->emptyStateHeading(__('Keine Schichten in den nächsten :days Tagen', ['days' => ShiftStatistics::UPCOMING_DAYS]))
            ->emptyStateIcon('heroicon-o-calendar');
    }
}
