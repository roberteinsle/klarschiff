<?php

namespace App\Filament\Resources\Shifts\RelationManagers;

use App\Filament\Tables\MobileSummary;
use App\Models\Shift;
use App\Models\ShiftChecklistItem;
use App\Support\Duration;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only view of what the cleaner ticked in this shift, with time and photos.
 */
class ChecklistItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'checklistItems';

    protected static ?string $title = 'Checkliste';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('position')
            ->paginated(false)
            ->description(fn (): ?string => $this->summary())
            ->emptyStateHeading(__('Noch nicht begonnen'))
            ->emptyStateDescription(__('Die Checkliste wird angelegt, sobald die Reinigungskraft sie öffnet.'))
            ->modifyQueryUsing(fn ($query) => $query->with('checker'))
            ->columns([
                MobileSummary::make(
                    __('Punkt'),
                    fn (ShiftChecklistItem $record): string => $record->title,
                    fn (ShiftChecklistItem $record): array => [
                        $record->section,
                        $record->defect_note !== null ? __('Mangel: :note', ['note' => $record->defect_note]) : null,
                        $record->checked_at === null
                            ? __('offen')
                            : __('erledigt :date', ['date' => $record->checked_at->timezone(Shift::TIMEZONE)->format('d.m., H:i')]).($record->checker ? ' '.__('von :name', ['name' => $record->checker->name]) : ''),
                    ],
                ),
                TextColumn::make('section')->label(__('Abschnitt'))->placeholder('–')->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('title')->label(__('Punkt'))->wrap()
                    ->description(fn (ShiftChecklistItem $record): ?string => $record->repeat_every ? __('nur jede :n. Reinigung', ['n' => $record->repeat_every]) : null)
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('target_minutes')
                    ->label(__('Sollzeit'))
                    ->formatStateUsing(fn (?int $state): ?string => Duration::format($state))
                    ->placeholder('–')
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('checked_at')
                    ->label(__('Erledigt'))
                    ->dateTime('d.m.Y, H:i', timezone: Shift::TIMEZONE)
                    ->placeholder(__('offen'))
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('defect_note')
                    ->label(__('Mangel'))
                    ->color('danger')
                    ->wrap()
                    ->placeholder('–')
                    ->url(fn (ShiftChecklistItem $record): ?string => $record->defect_photo_path ? route('app.checklist.defect.photo', [$record->shift_id, $record]) : null, shouldOpenInNewTab: true)
                    ->description(fn (ShiftChecklistItem $record): ?string => $record->defect_photo_path ? __('mit Foto') : null)
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('checker.name')->label(__('Von'))->placeholder('–')->visibleFrom(MobileSummary::BREAKPOINT),
                ImageColumn::make('photo_path')
                    ->label(__('Foto'))
                    ->state(fn (ShiftChecklistItem $record): ?string => $record->photo_path ? route('app.checklist.photo', [$record->shift_id, $record]) : null)
                    ->url(fn (ShiftChecklistItem $record): ?string => $record->photo_path ? route('app.checklist.photo', [$record->shift_id, $record]) : null, shouldOpenInNewTab: true)
                    ->imageHeight(48),
            ]);
    }

    private function summary(): ?string
    {
        /** @var Shift $shift */
        $shift = $this->getOwnerRecord();

        $parts = [];
        if ($shift->completed_at !== null) {
            $parts[] = __('Bereit gemeldet am :date von :name.', [
                'date' => $shift->completed_at->timezone(Shift::TIMEZONE)->format('d.m.Y, H:i'),
                'name' => $shift->completer->name ?? '–',
            ]);
        }
        $defects = $shift->checklistItems()->whereNotNull('defect_reported_at')->count();
        if ($defects > 0) {
            $parts[] = trans_choice(':count Mangel an Punkten gemeldet.|:count Mängel an Punkten gemeldet.', $defects, ['count' => $defects]);
        }
        if ($shift->cleaner_report !== null) {
            $parts[] = __('Mängel und Hinweise: :report', ['report' => $shift->cleaner_report]);
        }

        return $parts === [] ? null : implode(' ', $parts);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('update', $ownerRecord) ?? false;
    }
}
