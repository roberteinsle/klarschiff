<?php

namespace App\Filament\Resources\InvitationRequests;

use App\Enums\InvitationStatus;
use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\InvitationRequests\Pages\ListInvitationRequests;
use App\Filament\Tables\MobileSummary;
use App\Models\InvitationRequest;
use App\Services\Registration\InvitationService;
use App\Services\Registration\RegistrationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Requests for an invitation (/einladung). Platform admins only, see InvitationRequestPolicy.
 */
class InvitationRequestResource extends Resource
{
    use ResolvesActor;

    protected static ?string $model = InvitationRequest::class;

    protected static ?string $slug = 'einladungen';

    protected static ?string $modelLabel = 'Anfrage';

    protected static ?string $pluralModelLabel = 'Einladungen';

    protected static ?int $navigationSort = 45;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // Requests have no company; nobody but a platform admin sees any. Unconfirmed ones may
        // come from someone else than the owner of the address, so they stay out of sight.
        return static::actor()->isSuperAdmin() ? $query->whereNot('status', InvitationStatus::Unconfirmed) : $query->whereRaw('1 = 0');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getEloquentQuery()->where('status', InvitationStatus::Pending)->count();

        return $pending === 0 ? null : (string) $pending;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('Offene Anfragen');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'md' => 2])->components([
            TextEntry::make('name')->label(__('Name'))->state(fn (InvitationRequest $record): string => $record->fullName()),
            TextEntry::make('status')
                ->label(__('Status'))
                ->badge()
                ->state(fn (InvitationRequest $record): string => $record->statusLabel())
                ->color(fn (InvitationRequest $record): string => static::statusColor($record)),
            TextEntry::make('email')->label(__('E-Mail'))->copyable()->copyMessage(__('Kopiert')),
            TextEntry::make('phone')->label(__('Telefon'))->placeholder(__('nicht angegeben')),
            TextEntry::make('message')
                ->label(fn (): string => app(RegistrationSettings::class)->question())
                ->placeholder(__('nicht angegeben'))
                ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(nl2br(e($state))))
                ->extraAttributes(['style' => 'overflow-wrap: anywhere'])
                ->columnSpanFull(),
            TextEntry::make('created_at')->label(__('Angefragt'))->dateTime('d.m.Y H:i', timezone: 'Europe/Berlin'),
            TextEntry::make('confirmed_at')->label(__('E-Mail bestätigt'))->dateTime('d.m.Y H:i', timezone: 'Europe/Berlin')->placeholder(__('nicht bestätigt')),
            TextEntry::make('expires_at')
                ->label(__('Link gilt bis'))
                ->dateTime('d.m.Y H:i', timezone: 'Europe/Berlin')
                ->visible(fn (InvitationRequest $record): bool => $record->status === InvitationStatus::Invited),
            TextEntry::make('deleted_from')
                ->label(__('Wird gelöscht ab'))
                ->state(fn (InvitationRequest $record): ?string => $record->deletedFrom()?->timezone('Europe/Berlin')->format('d.m.Y'))
                ->visible(fn (InvitationRequest $record): bool => $record->deletedFrom() !== null),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                MobileSummary::make(
                    __('Anfrage'),
                    fn (InvitationRequest $record): string => $record->fullName(),
                    fn (InvitationRequest $record): array => [
                        $record->created_at?->timezone('Europe/Berlin')->format('d.m.Y'),
                        $record->email,
                        str((string) $record->message)->squish()->limit(80)->toString(),
                    ],
                ),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->state(fn (InvitationRequest $record): string => $record->fullName())
                    ->searchable(['first_name', 'last_name'])
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('email')->label(__('E-Mail'))->searchable()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('message')->label(__('Text'))->limit(80)->wrap()->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('created_at')
                    ->label(__('Angefragt'))
                    ->dateTime('d.m.Y H:i', timezone: 'Europe/Berlin')
                    ->sortable()
                    ->visibleFrom(MobileSummary::BREAKPOINT),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->state(fn (InvitationRequest $record): string => $record->statusLabel())
                    ->color(fn (InvitationRequest $record): string => static::statusColor($record)),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('Keine Anfragen'))
            ->emptyStateDescription(__('Fragt jemand auf der Startseite eine Einladung an und bestätigt die E-Mail-Adresse, steht die Anfrage hier und du bekommst eine E-Mail.'))
            ->recordAction('view')
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label(__('Ansehen'))
                        ->modalHeading(__('Anfrage'))
                        ->extraModalFooterActions([
                            static::inviteAction()->cancelParentActions(),
                            static::declineAction()->cancelParentActions(),
                        ]),
                    static::inviteAction(),
                    static::declineAction(),
                    static::deleteAction(),
                ]),
            ]);
    }

    protected static function inviteAction(): Action
    {
        $again = fn (InvitationRequest $record): bool => $record->status === InvitationStatus::Invited;

        return Action::make('invite')
            ->label(fn (InvitationRequest $record): string => $again($record) ? __('Einladung erneut senden') : __('Einladung senden'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (InvitationRequest $record): bool => static::actor()->can('invite', $record))
            ->requiresConfirmation()
            ->modalHeading(fn (InvitationRequest $record): string => $again($record) ? __('Einladung erneut senden?') : __('Einladung senden?'))
            ->modalDescription(fn (InvitationRequest $record): string => __('Der Link geht an :email und gilt :days Tage. Damit legt :name eine eigene Firma an und wird ihr Admin.', [
                'email' => $record->email,
                'days' => InvitationService::validDays(),
                'name' => $record->fullName(),
            ]).($again($record) ? ' '.__('Der bisherige Link gilt dann nicht mehr.') : ''))
            ->modalSubmitActionLabel(__('Einladung senden'))
            ->action(function (InvitationRequest $record, Component $livewire): void {
                try {
                    $sent = app(InvitationService::class)->invite(static::actor(), $record);
                } catch (ValidationException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                $livewire->dispatch('refresh-sidebar');

                $sent
                    ? Notification::make()->title(__('Einladung gesendet'))->success()->send()
                    : Notification::make()
                        ->title(__('Die E-Mail ging nicht raus'))
                        ->body(__('Prüf den E-Mail-Versand und wähle dann „Einladung erneut senden“.'))
                        ->danger()
                        ->persistent()
                        ->send();
            });
    }

    /**
     * No question first: nothing is sent, and "Einladung senden" takes it back.
     */
    protected static function declineAction(): Action
    {
        return Action::make('decline')
            ->label(fn (InvitationRequest $record): string => $record->status === InvitationStatus::Invited ? __('Einladung zurückziehen') : __('Ablehnen'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('gray')
            ->visible(fn (InvitationRequest $record): bool => static::actor()->can('decline', $record))
            ->action(function (InvitationRequest $record, Component $livewire): void {
                app(InvitationService::class)->decline(static::actor(), $record);
                $livewire->dispatch('refresh-sidebar');

                Notification::make()
                    ->title(__('Anfrage abgelehnt'))
                    ->body(__('Die Person bekommt keine E-Mail. Die Anfrage wird nach :days Tagen gelöscht, bis dahin kannst du sie noch einladen.', ['days' => InvitationService::retentionDays()]))
                    ->success()
                    ->send();
            });
    }

    protected static function deleteAction(): Action
    {
        return Action::make('delete')
            ->label(__('Löschen'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (InvitationRequest $record): bool => static::actor()->can('delete', $record))
            ->requiresConfirmation()
            ->modalHeading(__('Anfrage löschen?'))
            ->modalDescription(__('Alle Angaben der Anfrage werden gelöscht, ein noch offener Link gilt nicht mehr. Ein bereits angelegtes Konto bleibt bestehen.'))
            ->modalSubmitActionLabel(__('Anfrage löschen'))
            ->action(function (InvitationRequest $record, Component $livewire): void {
                app(InvitationService::class)->delete(static::actor(), $record);
                $livewire->dispatch('refresh-sidebar');
            })
            ->successNotificationTitle(__('Anfrage gelöscht'));
    }

    protected static function statusColor(InvitationRequest $record): string
    {
        return match ($record->status) {
            InvitationStatus::Accepted => 'success',
            InvitationStatus::Pending => 'primary',
            default => 'gray',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvitationRequests::route('/'),
        ];
    }
}
