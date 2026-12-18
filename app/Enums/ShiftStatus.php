<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ShiftStatus: string implements HasColor, HasLabel
{
    /** No cleaner yet; every cleaner of the property may claim it. */
    case Open = 'open';

    /** A cleaner was assigned by an admin or claimed the shift. */
    case Assigned = 'assigned';

    /** Called off, e.g. after a cancelled booking or a no-show. */
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Open => __('Offen'),
            self::Assigned => __('Übernommen'),
            self::Cancelled => __('Abgesagt'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Assigned => 'primary',
            self::Cancelled => 'gray',
        };
    }
}
