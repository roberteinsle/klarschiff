<?php

namespace App\Support\Legal;

/**
 * Validation rules for the operator details (admin page Rechtliches and LegalPages::save).
 */
final class LegalRules
{
    /** Own Markdown text at the start or end of the imprint or privacy policy. */
    public const int TEXT_MAX = 20000;

    /** Fields without which neither page is shown. */
    public const array REQUIRED = ['operator', 'street', 'postcode_city', 'email'];

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'operator' => ['required', 'string', 'max:200'],
            'representative' => ['nullable', 'string', 'max:200'],
            'street' => ['required', 'string', 'max:200'],
            'postcode_city' => ['required', 'string', 'max:200'],
            'country' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:50'],
            'vat_id' => ['nullable', 'string', 'max:50'],
            'register_court' => ['nullable', 'string', 'max:200'],
            'register_number' => ['nullable', 'string', 'max:100'],
            'responsible' => ['nullable', 'string', 'max:1000'],
            'supervisory' => ['nullable', 'string', 'max:1000'],
            'profession' => ['nullable', 'string', 'max:2000'],
            'dispute_participation' => ['nullable', 'boolean'],
            'dispute_body' => ['nullable', 'string', 'max:1000'],
            'hoster' => ['nullable', 'string', 'max:1000'],
            'log_retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'cloudflare' => ['nullable', 'boolean'],
            'dpo' => ['nullable', 'string', 'max:1000'],
            'imprint_intro' => ['nullable', 'string', 'max:'.self::TEXT_MAX],
            'imprint_extra' => ['nullable', 'string', 'max:'.self::TEXT_MAX],
            'privacy_intro' => ['nullable', 'string', 'max:'.self::TEXT_MAX],
            'privacy_extra' => ['nullable', 'string', 'max:'.self::TEXT_MAX],
            'terms_published' => ['nullable', 'boolean'],
            'terms_extra' => ['nullable', 'string', 'max:'.self::TEXT_MAX],
        ];
    }
}
