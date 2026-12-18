<?php

namespace App\Services\Legal;

use App\Models\LegalSetting;
use App\Support\Legal\LegalDetails;
use App\Support\Legal\LegalRules;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Imprint and privacy policy, built on request from the operator details (admin → Rechtliches)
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

        return is_array($details) ? $details : [];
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
     * Footer links to both pages, empty while the details are incomplete.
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
        return $kind === self::IMPRINT ? __('Impressum') : __('Datenschutzerklärung');
    }

    /**
     * The page as HTML. Values and the operator's own texts are Markdown; any HTML in them
     * is escaped and unsafe links (javascript: …) are dropped.
     */
    public function html(string $kind): string
    {
        $markdown = view('legal.'.($kind === self::IMPRINT ? 'imprint' : 'privacy'), [
            'd' => new LegalDetails($this->details()),
            'logRetentionDays' => $this->logRetentionDays(),
            'date' => $this->updatedAt()?->timezone('Europe/Berlin')->translatedFormat('j. F Y'),
        ])->render();

        return Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    public function updatedAt(): ?CarbonInterface
    {
        return $this->setting()?->updated_at;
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
