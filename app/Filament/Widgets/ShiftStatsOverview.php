<?php

namespace App\Filament\Widgets;

use App\Enums\ShiftStatus;
use App\Filament\Concerns\ResolvesActor;
use App\Filament\Resources\Shifts\ShiftResource;
use App\Models\Shift;
use App\Services\ShiftStatistics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Key figures about shifts on the admin dashboard.
 */
class ShiftStatsOverview extends StatsOverviewWidget
{
    use ResolvesActor;

    protected static ?int $sort = -10;

    protected static ?bool $isLazyLoaded = false;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return static::actor()->can('viewAny', Shift::class);
    }

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $stats = app(ShiftStatistics::class)->summary(static::actor());

        return [
            Stat::make(__('Schichten heute'), $stats['today'])
                ->description(match (true) {
                    $stats['today'] === 0 => __('Heute ist nichts geplant'),
                    default => __($stats['today_running'] === 1 ? ':running läuft gerade, :done erledigt' : ':running laufen gerade, :done erledigt', [
                        'running' => $stats['today_running'],
                        'done' => $stats['today_completed'],
                    ]),
                })
                ->icon(Heroicon::OutlinedCalendarDays)
                ->url(ShiftResource::getUrl('index')),

            Stat::make(__('Unbesetzt'), $stats['unassigned'])
                ->description($stats['unassigned_urgent'] > 0
                    ? __('davon :count in den nächsten :hours Stunden', ['count' => $stats['unassigned_urgent'], 'hours' => ShiftStatistics::URGENT_HOURS])
                    : __('Kommende Schichten ohne Reinigungskraft'))
                ->descriptionIcon($stats['unassigned_urgent'] > 0 ? Heroicon::OutlinedExclamationTriangle : null)
                ->color(match (true) {
                    $stats['unassigned_urgent'] > 0 => 'danger',
                    $stats['unassigned'] > 0 => 'warning',
                    default => 'success',
                })
                ->icon(Heroicon::OutlinedUserPlus)
                ->url(ShiftResource::getUrl('index', ['filters' => [
                    'status' => ['value' => ShiftStatus::Open->value],
                ]])),

            Stat::make(__('Ohne Abschluss'), $stats['unfinished'])
                ->description(__('Vorbei, Checkliste nicht abgeschlossen'))
                ->color($stats['unfinished'] > 0 ? 'warning' : 'success')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->url(ShiftResource::getUrl('index', ['filters' => [
                    'upcoming' => ['isActive' => false],
                    'unfinished' => ['isActive' => true],
                ]])),

            Stat::make(__('Erledigt im :month', ['month' => now(Shift::TIMEZONE)->translatedFormat('F')]), $stats['completed_this_month'])
                ->description(__(':count Schichten in den nächsten :days Tagen', ['count' => $stats['next_days'], 'days' => ShiftStatistics::UPCOMING_DAYS]))
                ->color('success')
                ->icon(Heroicon::OutlinedCheckBadge),
        ];
    }
}
