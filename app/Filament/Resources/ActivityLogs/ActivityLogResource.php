<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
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
                TextColumn::make('created_at')
                    ->label(__('Zeit'))
                    ->dateTime('d.m.Y H:i:s', timezone: 'Europe/Berlin')
                    ->sortable(),
                TextColumn::make('user.name')->label(__('Wer'))->placeholder(__('System')),
                TextColumn::make('event')
                    ->label(__('Was'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'created' => __('angelegt'),
                        'updated' => __('geändert'),
                        'deleted' => __('gelöscht'),
                        default => $state,
                    }),
                TextColumn::make('subject_type')->label(__('Bereich'))->formatStateUsing(fn (string $state): string => class_basename($state)),
                TextColumn::make('subject_id')->label(__('Nr.')),
                TextColumn::make('company.name')
                    ->label(__('Firma'))
                    ->visible(fn (): bool => static::actor()->isSuperAdmin()),
                TextColumn::make('changes')
                    ->label(__('Änderungen'))
                    ->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', array_keys($state)) : (string) $state)
                    ->wrap(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
        ];
    }
}
