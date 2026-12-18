<?php

namespace App\Support\Legal;

/**
 * Writes and links phone numbers from the legal details in international format, however
 * they were entered: "030 / 123 456-0" becomes "+49 30 123 456 0" and "tel:+49301234560".
 * The calling code comes from the country field (default Germany). Taken from EinsleCMS.
 */
final class Phone
{
    public const string DEFAULT_CODE = '49';

    /** Calling codes by country name or ISO code, lower case. */
    private const array CODES = [
        'de' => '49', 'deutschland' => '49', 'germany' => '49',
        'at' => '43', 'österreich' => '43', 'oesterreich' => '43', 'austria' => '43',
        'ch' => '41', 'schweiz' => '41', 'switzerland' => '41',
        'li' => '423', 'liechtenstein' => '423',
        'lu' => '352', 'luxemburg' => '352', 'luxembourg' => '352',
        'nl' => '31', 'niederlande' => '31', 'netherlands' => '31',
        'be' => '32', 'belgien' => '32', 'belgium' => '32',
        'fr' => '33', 'frankreich' => '33', 'france' => '33',
        'it' => '39', 'italien' => '39', 'italy' => '39',
        'es' => '34', 'spanien' => '34', 'spain' => '34',
        'dk' => '45', 'dänemark' => '45', 'denmark' => '45',
        'pl' => '48', 'polen' => '48', 'poland' => '48',
        'cz' => '420', 'tschechien' => '420', 'czechia' => '420',
        'gb' => '44', 'uk' => '44', 'großbritannien' => '44', 'vereinigtes königreich' => '44', 'united kingdom' => '44',
    ];

    public static function callingCode(?string $country): string
    {
        $key = mb_strtolower(trim((string) $country));

        return self::CODES[$key] ?? self::DEFAULT_CODE;
    }

    /**
     * Readable international format, digit groups as entered; null without digits.
     */
    public static function international(?string $phone, ?string $country = null): ?string
    {
        $phone = trim((string) $phone);

        if (preg_match('/\d/', $phone) !== 1) {
            return null;
        }

        // "+49 (0)30 …": the (0) is not part of the international number.
        $phone = (string) preg_replace('/\(\s*0\s*\)/', ' ', $phone);
        $international = str_starts_with($phone, '+') || str_starts_with($phone, '00');
        $groups = preg_split('/\D+/', $phone, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($international) {
            if (str_starts_with($phone, '00')) {
                $groups[0] = substr($groups[0], 2);
            }
        } else {
            // National number: drop the leading 0, prepend the calling code.
            $groups[0] = ltrim($groups[0], '0');
            array_unshift($groups, self::callingCode($country));
        }

        $groups = array_values(array_filter($groups, fn (string $group): bool => $group !== ''));

        return $groups === [] ? null : '+'.implode(' ', $groups);
    }

    /**
     * Link target: tel:+4930123456; null without digits.
     */
    public static function uri(?string $phone, ?string $country = null): ?string
    {
        $international = self::international($phone, $country);

        return $international === null ? null : 'tel:+'.preg_replace('/\D/', '', $international);
    }
}
