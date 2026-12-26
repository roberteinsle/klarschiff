<?php

namespace App\Support;

/**
 * Link that opens an address in the maps app of the visitor's device.
 */
class MapLink
{
    public static function for(string $address, ?string $userAgent): string
    {
        $query = rawurlencode($address);

        return match (true) {
            // geo: opens the default maps app; iOS browsers do not support it.
            str_contains((string) $userAgent, 'Android') => 'geo:0,0?q='.$query,
            // iPads identify as Macintosh; both ship with Apple Maps.
            preg_match('/iPhone|iPad|iPod|Macintosh/', (string) $userAgent) === 1 => 'https://maps.apple.com/?q='.$query,
            default => 'https://www.google.com/maps/search/?api=1&query='.$query,
        };
    }
}
