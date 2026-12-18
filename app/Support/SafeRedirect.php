<?php

namespace App\Support;

/**
 * Only internal paths are allowed as redirect targets (open redirect).
 */
class SafeRedirect
{
    public static function path(mixed $value): ?string
    {
        if (! is_string($value) || $value === '' || strlen($value) > 2000) {
            return null;
        }

        // Must start with exactly one slash: blocks "//evil.example" and "/\evil.example".
        if (! str_starts_with($value, '/') || str_starts_with($value, '//') || str_starts_with($value, '/\\')) {
            return null;
        }

        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $value) === 1) {
            return null;
        }

        return $value;
    }
}
