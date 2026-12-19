<?php

namespace App\Filament\Tables;

use Closure;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Card-like column for admin tables on small screens.
 *
 * Wide tables scroll sideways on a phone and hide most of their content.
 * Each table therefore shows this single column below the `md` breakpoint
 * (title in bold, details in one line below) and its regular columns,
 * marked with `->visibleFrom('md')`, from `md` upwards. The regular columns
 * stay registered on every screen size, so search, sorting and filters keep
 * working on mobile.
 */
final class MobileSummary
{
    public const string BREAKPOINT = 'md';

    /**
     * @template TModel of Model
     *
     * @param  Closure(TModel): ?string  $title
     * @param  Closure(TModel): array<int, mixed>  $details  entries that are not a non-empty string are skipped
     */
    public static function make(string $label, Closure $title, Closure $details): TextColumn
    {
        return TextColumn::make('mobile_summary')
            ->label($label)
            ->state(fn (Model $record): ?string => $title($record))
            ->description(fn (Model $record): ?string => self::join($details($record)))
            ->weight(FontWeight::SemiBold)
            ->wrap()
            ->hiddenFrom(self::BREAKPOINT);
    }

    /**
     * @param  array<int, mixed>  $parts
     */
    public static function join(array $parts): ?string
    {
        $parts = array_values(array_filter($parts, fn (mixed $part): bool => is_string($part) && $part !== ''));

        return $parts === [] ? null : implode(' · ', $parts);
    }
}
