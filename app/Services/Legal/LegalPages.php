<?php

namespace App\Services\Legal;

use App\Models\LegalSetting;
use App\Services\Registration\RegistrationSettings;
use App\Support\Legal\LegalDetails;
use App\Support\Legal\LegalRules;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Imprint, privacy policy and terms, built on request from the operator details (admin → Rechtliches)
 * and the Markdown templates in resources/views/legal. The approach follows EinsleCMS.
 * Nothing personal lives in the repository: the details are stored in the database only.
 *
 * The templates are a starting point and no legal advice. When a module starts processing
 * new personal data (photos, checklists …), extend resources/views/legal/privacy.blade.php.
 */
class LegalPages
{
    public const string IMPRINT = 'imprint';

    public const string PRIVACY = 'privacy';

    public const string TERMS = 'terms';

    /** Last change of the wording in privacy.blade.php; move it along when the text changes. */
    public const string PRIVACY_TEXT_DATE = '2027-01-01';

    /** The same for terms.blade.php. */
    public const string TERMS_TEXT_DATE = '2027-01-01';

    /** Default retention of web server logs, in days. */
    public const int LOG_RETENTION_DAYS = 14;

    private ?LegalSetting $setting = null;

    private bool $loaded = false;

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        $details = $this->setting()?->details;

        // The Cloudflare section is on unless the operator switches it off (docs/STANDARDS.md
        // recommends Cloudflare in front of every public app).
        return ['cloudflare' => true, ...(is_array($details) ? $details : [])];
    }

    /**
     * Both pages exist once the required operator details are filled in.
     */
    public function isComplete(): bool
    {
        $details = new LegalDetails($this->details());

        foreach (LegalRules::REQUIRED as $key) {
            if (! $details->has($key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The terms are a draft until a platform admin publishes them.
     */
    public function termsPublished(): bool
    {
        return $this->isComplete() && (bool) ($this->details()['terms_published'] ?? false);
    }

    /**
     * Footer links to the pages, empty while the details are incomplete.
     *
     * @return list<array{label: string, url: string}>
     */
    public function links(): array
    {
        if (! $this->isComplete()) {
            return [];
        }

        return [
            ['label' => __('Impressum'), 'url' => route('legal.imprint')],
            ['label' => __('Datenschutz'), 'url' => route('legal.privacy')],
            ...($this->termsPublished() ? [['label' => __('Nutzungsbedingungen'), 'url' => route('legal.terms')]] : []),
        ];
    }

    /**
     * Validates and stores the operator details; unknown keys are dropped.
     *
     * @param  array<string, mixed>  $input
     */
    public function save(array $input): LegalSetting
    {
        $validated = Validator::make($input, LegalRules::rules())->validate();

        $setting = $this->setting() ?? new LegalSetting;
        $setting->fill(['details' => $validated])->save();

        $this->setting = $setting;
        $this->loaded = true;

        return $setting;
    }

    public function title(string $kind): string
    {
        return match ($kind) {
            self::IMPRINT => __('Impressum'),
            self::TERMS => __('Nutzungsbedingungen'),
            default => __('Datenschutzerklärung'),
        };
    }

    /**
     * Short summary for search results and link previews.
     */
    public function description(string $kind): string
    {
        $app = ['app' => config('app.name')];

        return match ($kind) {
            self::IMPRINT => __('Wer :app betreibt: Anbieter, Anschrift und Kontakt.', $app),
            self::TERMS => __('Regeln für die Nutzung von :app: Leistung, Konto, Kosten und Haftung.', $app),
            default => __('Welche Daten :app verarbeitet, wofür, wie lange und welche Rechte du hast.', $app),
        };
    }

    /**
     * The page as HTML. Values and the operator's own texts are Markdown; any HTML in them
     * is escaped and unsafe links (javascript: …) are dropped.
     */
    public function html(string $kind): string
    {
        $markdown = view('legal.'.match ($kind) {
            self::IMPRINT => 'imprint',
            self::TERMS => 'terms',
            default => 'privacy',
        }, [
            'd' => new LegalDetails($this->details()),
            'registration' => app(RegistrationSettings::class)->mode(),
            'logRetentionDays' => $this->logRetentionDays(),
            'date' => $this->updatedAt($kind)?->timezone('Europe/Berlin')->translatedFormat('j. F Y'),
        ])->render();

        return Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * Last change of the details or, for privacy policy and terms, of their wording.
     */
    public function updatedAt(string $kind = self::IMPRINT): ?CarbonInterface
    {
        $updated = $this->setting()?->updated_at;

        $wording = match ($kind) {
            self::PRIVACY => self::PRIVACY_TEXT_DATE,
            self::TERMS => self::TERMS_TEXT_DATE,
            default => null,
        };

        return $wording !== null && $updated !== null
            ? $updated->max(Carbon::parse($wording, 'Europe/Berlin'))
            : $updated;
    }

    private function logRetentionDays(): int
    {
        $days = $this->details()['log_retention_days'] ?? null;

        return is_numeric($days) ? (int) $days : self::LOG_RETENTION_DAYS;
    }

    private function setting(): ?LegalSetting
    {
        if (! $this->loaded) {
            $this->setting = LegalSetting::query()->oldest('id')->first();
            $this->loaded = true;
        }

        return $this->setting;
    }
}
