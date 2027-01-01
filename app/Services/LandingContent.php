<?php

namespace App\Services;

use App\Enums\RegistrationMode;
use App\Services\Legal\LegalPages;
use App\Services\Registration\InvitationService;
use App\Services\Registration\RegistrationSettings;
use App\Support\Legal\LegalDetails;
use App\Support\PublicUrl;

/**
 * What the landing page, its Schema.org data and /llms.txt say about the app, in one place so
 * the three never contradict each other. Only facts that are true today: no invented price,
 * rating or customer. Update the answers when a feature changes.
 */
class LandingContent
{
    public function __construct(private LegalPages $legal, private RegistrationSettings $registration) {}

    public function registrationMode(): RegistrationMode
    {
        return $this->registration->mode();
    }

    /**
     * Label of the button that leads to /einladung; null while registration is closed.
     */
    public function registrationLabel(): ?string
    {
        return match ($this->registrationMode()) {
            RegistrationMode::Open => __('Konto anlegen'),
            RegistrationMode::Invite => __('Einladung anfragen'),
            RegistrationMode::Closed => null,
        };
    }

    /**
     * How a landlord gets an account on this installation.
     */
    private function registrationAnswer(): string
    {
        $days = ['days' => InvitationService::validDays()];

        return match ($this->registrationMode()) {
            RegistrationMode::Open => __('Ja. Als Vermieter trägst du dich auf der Seite „Konto anlegen“ ein und bekommst einen Link per E-Mail. Er gilt :days Tage. Konten für deine Reinigungskräfte legst du danach selbst an.', $days),
            RegistrationMode::Invite => __('Ein Konto bekommst du auf Einladung. Die fragst du als Vermieter auf der Seite „Einladung anfragen“ an und bestätigst deine E-Mail-Adresse. Bei einer Zusage kommt ein Link per E-Mail, er gilt :days Tage. Konten für deine Reinigungskräfte legst du danach selbst an.', $days),
            RegistrationMode::Closed => __('Nein. Konten für Vermieter legt der Betreiber an. Konten für Reinigungskräfte legt der Vermieter an.'),
        };
    }

    public function title(): string
    {
        return __('Reinigung für Ferienwohnungen organisieren – :app', ['app' => $this->app()]);
    }

    public function description(): string
    {
        return __('Putzschichten digital annehmen und Checklisten am Handy abhaken. :app verbindet Vermieter von Ferienwohnungen mit ihren Reinigungskräften.', ['app' => $this->app()]);
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    public function faq(): array
    {
        $app = ['app' => $this->app()];

        return [
            [
                'question' => __('Was ist :app?', $app),
                'answer' => __(':app ist eine Web-App, mit der Vermieter die Reinigung ihrer Ferienwohnungen organisieren. Reinigungskräfte übernehmen Putzschichten am Handy und haken vor Ort die Checkliste der Wohnung ab.', $app),
            ],
            [
                'question' => __('Was kostet :app?', $app),
                'answer' => __('Für Reinigungskräfte ist :app kostenlos. Was Vermieter bezahlen, wird einzeln vereinbart. Wer :app auf einem eigenen Server betreibt, zahlt keine Lizenzgebühr.', $app),
            ],
            [
                'question' => __('Kann ich mich selbst registrieren?'),
                'answer' => $this->registrationAnswer(),
            ],
            [
                'question' => __('Kann ich :app selbst hosten?', $app),
                'answer' => __('Ja. :app ist Open Source unter der AGPL-3.0 und kommt als fertiges Docker-Image. Du brauchst einen kleinen Server, eine Domain und ein Postfach für die Anmeldelinks. Die Anleitung führt Schritt für Schritt durch die Installation mit Coolify.', $app),
            ],
            [
                'question' => __('Muss ich eine App installieren?'),
                'answer' => __('Nein. :app läuft im Browser auf Handy und Computer. Auf dem Handy kannst du es wie eine App auf den Startbildschirm legen.', $app),
            ],
            [
                'question' => __('Woran erkenne ich, dass eine Wohnung bereit ist?'),
                'answer' => __('Sobald die Reinigungskraft die Checkliste abgeschlossen hat, steht die Schicht in :app auf „Bereit“. Du siehst Häkchen mit Uhrzeit, Fotos und gemeldete Mängel. Eine Nachricht aufs Handy gibt es noch nicht.', $app),
            ],
            [
                'question' => __('Übernimmt :app Buchungen aus meinem Kalender?', $app),
                'answer' => __('Nein, noch nicht. Putzschichten legst du von Hand an, mit Wohnung, Tag und Uhrzeit. Eine Anbindung an Buchungskalender oder Channel-Manager gibt es noch nicht.'),
            ],
            [
                'question' => __('Vermittelt :app Reinigungskräfte?', $app),
                'answer' => __('Nein. :app ist ein Werkzeug zur Organisation. Du arbeitest mit deinen eigenen Reinigungskräften und vereinbarst Bezahlung und Arbeitszeit direkt mit ihnen.', $app),
            ],
        ];
    }

    /**
     * Schema.org graph for the landing page. No offer: there is no public price.
     *
     * @return array<string, mixed>
     */
    public function schema(): array
    {
        $home = PublicUrl::route('home');
        $sourceUrl = config('landing.source_url');

        $application = [
            '@type' => 'WebApplication',
            '@id' => $home.'#app',
            'name' => $this->app(),
            'url' => $home,
            'description' => $this->description(),
            'image' => PublicUrl::to('images/social-preview.png'),
            'inLanguage' => 'de',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Any',
            'browserRequirements' => __('Aktueller Browser mit JavaScript'),
            'license' => 'https://www.gnu.org/licenses/agpl-3.0.html',
            'featureList' => [
                __('Putzschichten anlegen und am Handy übernehmen'),
                __('Checkliste pro Wohnung mit Fotos und Mängelmeldung'),
                __('Getrennte Daten für mehrere Vermieter'),
                __('Anmeldung per Passkey oder Link per E-Mail'),
            ],
        ];

        if ($sourceUrl) {
            $application['sameAs'] = [$sourceUrl];
        }

        $graph = [
            [
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'name' => $this->app(),
                'url' => $home,
                'inLanguage' => 'de',
            ],
        ];

        // The operator is known only from admin → Rechtliches; name only, the rest is in the imprint.
        if ($this->legal->isComplete()) {
            $operator = ['@id' => $home.'#operator'];
            $graph[0]['publisher'] = $operator;
            $application['provider'] = $operator;
            $graph[] = [
                '@type' => 'Organization',
                ...$operator,
                'name' => (new LegalDetails($this->legal->details()))->raw('operator'),
                'url' => $home,
                'logo' => PublicUrl::to('icons/icon-512.png'),
            ];
        }

        $graph[] = $application;
        $graph[] = [
            '@type' => 'FAQPage',
            '@id' => $home.'#faq',
            'inLanguage' => 'de',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $this->faq()),
        ];

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * /llms.txt (https://llmstxt.org): short Markdown summary for AI assistants.
     */
    public function llmsText(): string
    {
        $lines = ['# '.$this->app(), '', '> '.$this->faq()[0]['answer'], '', '## '.__('Häufige Fragen'), ''];

        foreach ($this->faq() as $item) {
            array_push($lines, '### '.$item['question'], '', $item['answer'], '');
        }

        array_push($lines, '## '.__('Seiten'), '', '- ['.__('Startseite').']('.PublicUrl::route('home').'): '.$this->description());

        if ($label = $this->registrationLabel()) {
            $lines[] = '- ['.$label.']('.PublicUrl::route('invitation.create').'): '.__('Formular für Vermieter, die :app nutzen möchten', ['app' => $this->app()]);
        }

        if ($this->legal->isComplete()) {
            $lines[] = '- ['.__('Impressum').']('.PublicUrl::route('legal.imprint').'): '.$this->legal->description(LegalPages::IMPRINT);
            $lines[] = '- ['.__('Datenschutzerklärung').']('.PublicUrl::route('legal.privacy').'): '.$this->legal->description(LegalPages::PRIVACY);

            if ($this->legal->termsPublished()) {
                $lines[] = '- ['.__('Nutzungsbedingungen').']('.PublicUrl::route('legal.terms').'): '.$this->legal->description(LegalPages::TERMS);
            }
        }

        if ($sourceUrl = config('landing.source_url')) {
            $lines[] = '- ['.__('Quellcode').']('.$sourceUrl.'): '.__('Open Source unter der AGPL-3.0, mit Installationsanleitung');
        }

        if ($serverGuideUrl = config('landing.server_guide_url')) {
            $lines[] = '- ['.__('Server und Coolify einrichten').']('.$serverGuideUrl.'): '.__('Gemeinsame Anleitung, vom Mieten des Servers bis zur Datensicherung');
        }

        if ($installUrl = config('landing.install_url')) {
            $lines[] = '- ['.__('Installationsanleitung').']('.$installUrl.'): '.__(':app auf dem eigenen Server einrichten, Schritt für Schritt', ['app' => $this->app()]);
        }

        return implode("\n", $lines)."\n";
    }

    private function app(): string
    {
        return (string) config('app.name', 'Klarschiff');
    }
}
