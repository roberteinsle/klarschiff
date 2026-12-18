<?php

namespace App\Filament\Resources\Shifts\RelationManagers;

use App\Models\Shift;
use App\Models\ShiftChecklistItem;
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
                TextColumn::make('section')->label(__('Abschnitt'))->placeholder('–'),
                TextColumn::make('title')->label(__('Punkt'))->wrap(),
                TextColumn::make('checked_at')
                    ->label(__('Erledigt'))
                    ->dateTime('d.m.Y, H:i', timezone: Shift::TIMEZONE)
                    ->placeholder(__('offen')),
                TextColumn::make('checker.name')->label(__('Von'))->placeholder('–'),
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
