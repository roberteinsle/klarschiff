<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Local replacement for ui-avatars.com: no external requests (privacy).
 * Returns an SVG with the initials as a data URI in the Klarschiff navy.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        return self::dataUri(Filament::getNameForDefaultAvatar($record));
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = array_map(
            fn (string $part): string => mb_strtoupper(mb_substr((string) preg_replace('/^[^\p{L}\p{N}]+/u', '', $part), 0, 1)),
            array_slice(array_values(array_filter($parts)), 0, 2),
        );

        return implode('', $letters) ?: '?';
    }

    public static function dataUri(string $name): string
    {
        $initials = htmlspecialchars(self::initials($name), ENT_QUOTES | ENT_XML1);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" fill="#102C40"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#FFFFFF" '
            .'font-family="Inter, Arial, sans-serif" font-size="26" font-weight="600">'.$initials.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
