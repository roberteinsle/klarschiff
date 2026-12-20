<?php

namespace App\Filament\Resources\McpTokens\Pages;

use App\Filament\Resources\McpTokens\McpTokenResource;
use App\Models\Company;
use App\Models\McpToken;
use App\Models\User;
use App\Services\McpTokenService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListMcpTokens extends ListRecords
{
    protected static string $resource = McpTokenResource::class;

    public function getSubheading(): ?string
    {
        return __('Mit einem MCP-Zugang bearbeitet Claude die Checklisten deiner Mietobjekte. Einrichtung: Handbuch, Seite „MCP“.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__('Zugang erzeugen'))
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->actor()->can('create', McpToken::class))
                ->modalHeading(__('MCP-Zugang erzeugen'))
                ->modalSubmitActionLabel(__('Erzeugen'))
                ->schema([
                    TextInput::make('name')
                        ->label(__('Bezeichnung'))
                        ->helperText(__('Wofür ist der Zugang, z. B. „Claude Desktop“? Steht im Protokoll bei jeder Änderung.'))
                        ->required()
                        ->maxLength(120),
                    Select::make('company_id')
                        ->label(__('Firma'))
                        ->options(fn () => Company::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->required()
                        ->visible(fn (): bool => $this->actor()->isSuperAdmin()),
                ])
                ->action(function (array $data): void {
                    [, $plain] = app(McpTokenService::class)->create($this->actor(), $data);

                    $this->replaceMountedAction('showToken', ['token' => $plain]);
                }),
        ];
    }

    /**
     * Shows the new token once. It is not stored in plain text anywhere.
     */
    public function showTokenAction(): Action
    {
        return Action::make('showToken')
            ->modalHeading(__('Neuer MCP-Zugang'))
            ->modalDescription(__('Kopiere den Schlüssel jetzt und trage ihn in Claude ein. Er wird nur dieses eine Mal angezeigt.'))
            ->fillForm(fn (array $arguments): array => ['token' => $arguments['token'] ?? '', 'url' => url('/mcp')])
            ->schema([
                TextInput::make('token')
                    ->label(__('Schlüssel'))
                    ->readOnly()
                    ->copyable(copyMessage: __('Kopiert'))
                    ->dehydrated(false),
                TextInput::make('url')
                    ->label(__('Adresse des MCP-Servers'))
                    ->readOnly()
                    ->copyable(copyMessage: __('Kopiert'))
                    ->dehydrated(false),
            ])
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Fertig'));
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
