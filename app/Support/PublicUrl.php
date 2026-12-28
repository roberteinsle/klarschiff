<?php

namespace App\Support;

/**
 * Absolute addresses for search engines and link previews. The host comes only from APP_URL,
 * never from the request.
 */
final class PublicUrl
{
    public static function route(string $name): string
    {
        return self::to(route($name, absolute: false));
    }

    public static function to(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}
