<?php

namespace App\Filament\Resources\McpTokens;

use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\McpTokens\Pages\ListMcpTokens;
use App\Filament\Tables\MobileSummary;
use App\Models\McpToken;
use App\Services\McpTokenService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tokens with which Claude (or another MCP client) edits the company's
 * checklists through /mcp. Created on the list page, shown once, revocable.
 */
class McpTokenResource extends Resource
{
    use ResolvesActor;

    protected static ?string $model = McpToken::class;

    protected static ?string $slug = 'mcp-zugaenge';

    protected static ?string $modelLabel = 'MCP-Zugang';

    protected static ?string $pluralModelLabel = 'MCP-Zugänge';

    protected static ?string $navigationLabel = 'MCP-Zugänge';

    protected static ?int $navigationSort = 80;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['company', 'user']);
        $actor = static::actor();

        return $actor->isSuperAdmin() ? $query : $query->where('company_id', $actor->company_id);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                MobileSummary::make(
                    __('MCP-Zugang'),
                    fn (McpToken $record): string => $record->name,
                    fn (McpToken $record): array => [
                        static::actor()->isSuperAdmin() ? $record->company->name : null,
                        __('von :name', ['name' => $record->user->name]),
                        static::lastUsed($record),
                    ],
                ),
                TextColumn::make('name')->label(__('Bezeichnung'))->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('company.name')
                    ->label(__('Firma'))
                    ->visible(fn (): bool => static::actor()->isSuperAdmin())
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('user.name')->label(__('Erstellt von'))->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('created_at')
                    ->label(__('Erstellt'))
                    ->dateTime('d.m.Y H:i', timezone: 'Europe/Berlin')
                    ->sortable()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('last_used_at')
                    ->label(__('Zuletzt benutzt'))
                    ->dateTime('d.m.Y H:i', timezone: 'Europe/Berlin')
                    ->placeholder(__('nie'))
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->state(fn (McpToken $record): string => $record->isRevoked() ? __('Widerrufen') : __('Aktiv'))
                    ->color(fn (McpToken $record): string => $record->isRevoked() ? 'gray' : 'success')
                    ->badge(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    Action::make('revoke')
                        ->label(__('Widerrufen'))
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription(__('Claude kann mit diesem Zugang danach nichts mehr lesen oder ändern. Das lässt sich nicht rückgängig machen.'))
                        ->visible(fn (McpToken $record): bool => static::actor()->can('revoke', $record))
                        ->action(function (McpToken $record): void {
                            app(McpTokenService::class)->revoke(static::actor(), $record);
                        })
                        ->successNotificationTitle(__('Zugang widerrufen')),
                ]),
            ]);
    }

    protected static function lastUsed(McpToken $record): string
    {
        if ($record->isRevoked()) {
            return __('widerrufen');
        }

        return $record->last_used_at === null
            ? __('nie benutzt')
            : __('zuletzt :time', ['time' => $record->last_used_at->timezone('Europe/Berlin')->format('d.m.Y H:i')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMcpTokens::route('/'),
        ];
    }
}
