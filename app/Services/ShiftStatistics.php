<?php

namespace App\Services;

use App\Enums\ShiftStatus;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Key figures about shifts for the admin dashboard, limited to what the
 * actor may see: super admins see every company, company admins their own.
 * Days and months are counted in Shift::TIMEZONE.
 */
class ShiftStatistics
{
    /** Open shifts starting within this many hours count as urgent. */
    public const int URGENT_HOURS = 48;

    /** Days ahead shown in the list of upcoming shifts. */
    public const int UPCOMING_DAYS = 7;

    /**
     * Shifts the actor may see on the dashboard. Cleaners see none here.
     *
     * @return Builder<Shift>
     */
    public function visibleShifts(User $actor): Builder
    {
        $query = Shift::query();

        return match (true) {
            $actor->isSuperAdmin() => $query,
            $actor->isCompanyAdmin() => $query->where('company_id', $actor->company_id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Planned (not cancelled) shifts that start within the next days, soonest first.
     *
     * @return Builder<Shift>
     */
    public function upcoming(User $actor): Builder
    {
        return $this->planned($actor)
            ->where('ends_at', '>', now())
            ->where('starts_at', '<', now(Shift::TIMEZONE)->startOfDay()->addDays(self::UPCOMING_DAYS + 1))
            ->orderBy('starts_at');
    }

    /**
     * @return array{
     *     today: int,
     *     today_running: int,
     *     today_completed: int,
     *     unassigned: int,
     *     unassigned_urgent: int,
     *     unfinished: int,
     *     completed_this_month: int,
     *     next_days: int,
     * }
     */
    public function summary(User $actor): array
    {
        $now = now();
        [$todayStart, $todayEnd] = $this->dayBounds(now(Shift::TIMEZONE));
        $monthStart = now(Shift::TIMEZONE)->startOfMonth()->utc();

        $today = fn (): Builder => $this->planned($actor)
            ->where('starts_at', '>=', $todayStart)
            ->where('starts_at', '<', $todayEnd);

        $unassigned = fn (): Builder => $this->visibleShifts($actor)
            ->where('status', ShiftStatus::Open)
            ->where('ends_at', '>', $now);

        return [
            'today' => $today()->count(),
            'today_running' => $today()
                ->whereNull('completed_at')
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>', $now)
                ->count(),
            'today_completed' => $today()->whereNotNull('completed_at')->count(),
            'unassigned' => $unassigned()->count(),
            'unassigned_urgent' => $unassigned()
                ->where('starts_at', '<', $now->copy()->addHours(self::URGENT_HOURS))
                ->count(),
            'unfinished' => $this->planned($actor)
                ->where('ends_at', '<=', $now)
                ->whereNull('completed_at')
                ->count(),
            'completed_this_month' => $this->visibleShifts($actor)
                ->where('completed_at', '>=', $monthStart)
                ->count(),
            'next_days' => $this->upcoming($actor)->count(),
        ];
    }

    /**
     * Shifts that were not cancelled.
     *
     * @return Builder<Shift>
     */
    protected function planned(User $actor): Builder
    {
        return $this->visibleShifts($actor)->where('status', '!=', ShiftStatus::Cancelled);
    }

    /**
     * Start and end of the local day, in UTC.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function dayBounds(Carbon $day): array
    {
        $start = $day->copy()->startOfDay();

        return [$start->copy()->utc(), $start->copy()->addDay()->utc()];
    }
}
