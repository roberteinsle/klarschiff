<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Tables\MobileSummary;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogResource extends Resource
{
    use ResolvesActor;

    protected static ?string $model = ActivityLog::class;

    protected static ?string $slug = 'protokoll';

    protected static ?string $modelLabel = 'Protokolleintrag';

    protected static ?string $pluralModelLabel = 'Protokoll';

    protected static ?int $navigationSort = 90;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['user', 'company']);
        $actor = static::actor();

        return $actor->isSuperAdmin() ? $query : $query->where('company_id', $actor->company_id);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                MobileSummary::make(
                    __('Eintrag'),
                    fn (ActivityLog $record): string => class_basename($record->subject_type).' #'.$record->subject_id.' '.static::eventLabel($record->event),
                    fn (ActivityLog $record): array => [
                        $record->created_at?->timezone('Europe/Berlin')->format('d.m.Y H:i'),
                        $record->user->name ?? __('System'),
                        static::actor()->isSuperAdmin() ? $record->company?->name : null,
                        static::changedFields($record->getAttribute('changes')),
                        $record->description,
                    ],
                ),
                TextColumn::make('created_at')
                    ->label(__('Zeit'))
                    ->dateTime('d.m.Y H:i:s', timezone: 'Europe/Berlin')
                    ->sortable()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('user.name')->label(__('Wer'))->placeholder(__('System'))->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('event')
                    ->label(__('Was'))
                    ->formatStateUsing(fn (string $state): string => static::eventLabel($state))
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('subject_type')->label(__('Bereich'))->formatStateUsing(fn (string $state): string => class_basename($state))->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('subject_id')->label(__('Nr.'))->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('company.name')
                    ->label(__('Firma'))
                    ->visible(fn (): bool => static::actor()->isSuperAdmin())
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('description')
                    ->label(__('Hinweis'))
                    ->wrap()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('changes')
                    ->label(__('Änderungen'))
                    ->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', array_keys($state)) : (string) $state)
                    ->wrap()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected static function changedFields(mixed $changes): ?string
    {
        return is_array($changes) && $changes !== [] ? implode(', ', array_keys($changes)) : null;
    }

    protected static function eventLabel(string $event): string
    {
        return match ($event) {
            'created' => __('angelegt'),
            'updated' => __('geändert'),
            'deleted' => __('gelöscht'),
            'invited' => __('eingeladen'),
            'declined' => __('abgelehnt'),
            'cleanup' => __('bereinigt'),
            default => $event,
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
        ];
    }
}
