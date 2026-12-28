<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\Legal\LegalPages;
use App\Support\Legal\LegalRules;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Operator details for the imprint (/impressum), privacy policy (/datenschutz) and terms
 * (/nutzungsbedingungen), as in EinsleCMS. Platform admins only. The public pages are built from these details on each
 * request, so a change is visible as soon as it is saved.
 *
 * @property-read Schema $form
 */
class ManageLegal extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'rechtliches';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('Rechtliches');
    }

    public function getTitle(): string
    {
        return __('Impressum und Datenschutz');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function mount(): void
    {
        $this->form->fill(['log_retention_days' => LegalPages::LOG_RETENTION_DAYS, ...app(LegalPages::class)->details()]);
    }

    public function form(Schema $schema): Schema
    {
        $toolbar = [['heading', 'bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']];

        return $schema
            ->components([
                Text::make(__('Aus diesen Angaben entstehen das Impressum (/impressum) und die Datenschutzerklärung (/datenschutz). Beide Seiten und die Links im Fuß der Startseite erscheinen, sobald die Pflichtfelder ausgefüllt sind. Die Vorlagen sind ein Ausgangspunkt und ersetzen keine Rechtsberatung.'))
                    ->color('warning'),
                Section::make(__('Betreiber'))
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('operator')->label(__('Name bzw. Firma mit Rechtsform'))->required()->maxLength(200),
                            TextInput::make('representative')->label(__('Vertreten durch'))->helperText(__('Bei Firmen: Geschäftsführung bzw. Vorstand'))->maxLength(200),
                            TextInput::make('street')->label(__('Straße und Hausnummer'))->required()->maxLength(200),
                            TextInput::make('postcode_city')->label(__('PLZ und Ort'))->required()->maxLength(200),
                            TextInput::make('country')->label(__('Land'))->helperText(__('Optional, z. B. bei Sitz außerhalb Deutschlands'))->maxLength(100),
                            TextInput::make('email')->label(__('E-Mail'))->email()->required()->maxLength(200),
                            TextInput::make('phone')->label(__('Telefon'))->tel()->maxLength(50),
                            TextInput::make('vat_id')->label(__('USt-IdNr.'))->maxLength(50),
                            TextInput::make('register_court')->label(__('Registergericht'))->maxLength(200),
                            TextInput::make('register_number')->label(__('Registernummer'))->placeholder('HRB 12345')->maxLength(100),
                        ]),
                        Textarea::make('responsible')
                            ->label(__('Verantwortlich nach § 18 Abs. 2 MStV'))
                            ->helperText(__('Name und Anschrift; leer = Betreiber'))
                            ->rows(3)
                            ->maxLength(1000),
                        Textarea::make('supervisory')->label(__('Aufsichtsbehörde'))->helperText(__('Nur bei erlaubnispflichtiger Tätigkeit'))->rows(2)->maxLength(1000),
                        Textarea::make('profession')->label(__('Berufsrechtliche Angaben'))->helperText(__('Z. B. Kammer, Berufsbezeichnung, Regelungen'))->rows(3)->maxLength(2000),
                        Toggle::make('dispute_participation')->label(__('Wir nehmen an Verbraucher-Schlichtungsverfahren teil'))->live(),
                        Textarea::make('dispute_body')
                            ->label(__('Verbraucherschlichtungsstelle'))
                            ->rows(3)
                            ->maxLength(1000)
                            ->visible(fn (Get $get): bool => (bool) $get('dispute_participation')),
                    ]),
                Section::make(__('Datenschutz'))
                    ->schema([
                        Textarea::make('hoster')->label(__('Hosting-Anbieter'))->helperText(__('Name und Anschrift des Anbieters, bei dem der Server steht'))->rows(3)->maxLength(1000),
                        TextInput::make('log_retention_days')->label(__('Server-Logs werden gelöscht nach (Tagen)'))->integer()->minValue(1)->maxValue(365)->required(),
                        Toggle::make('cloudflare')
                            ->label(__('Die Seite läuft über Cloudflare'))
                            ->helperText(__('Nimmt den Abschnitt zu Cloudflare in die Datenschutzerklärung auf.')),
                        Textarea::make('dpo')->label(__('Datenschutzbeauftragte(r)'))->helperText(__('Name und Kontakt, falls benannt'))->rows(3)->maxLength(1000),
                    ]),
                Section::make(__('Nutzungsbedingungen'))
                    ->description(__('Die Vorlage ist zuerst ein Entwurf, den nur Plattform-Admins sehen. Lies sie und lass sie am besten rechtlich prüfen, bevor du sie veröffentlichst.'))
                    ->schema([
                        Toggle::make('terms_published')
                            ->label(__('Nutzungsbedingungen veröffentlichen'))
                            ->helperText(__('Danach sind sie unter /nutzungsbedingungen für alle sichtbar und überall neben dem Datenschutz verlinkt.')),
                        MarkdownEditor::make('terms_extra')
                            ->label(__('Text am Ende der Nutzungsbedingungen'))
                            ->toolbarButtons($toolbar)
                            ->maxLength(LegalRules::TEXT_MAX),
                    ]),
                Section::make(__('Eigener Text'))
                    ->description(__('Steht am Anfang bzw. am Ende der Seite: am Anfang vor der ersten Überschrift, am Ende im Impressum nach den Pflichtangaben, in der Datenschutzerklärung vor dem Stand. Markdown: Überschriften mit ##, Listen, Links, **fett**. HTML wird nicht ausgeführt.'))
                    ->collapsible()
                    ->schema([
                        MarkdownEditor::make('imprint_intro')
                            ->label(__('Text am Anfang des Impressums'))
                            ->toolbarButtons($toolbar)
                            ->maxLength(LegalRules::TEXT_MAX),
                        MarkdownEditor::make('imprint_extra')
                            ->label(__('Text am Ende des Impressums'))
                            ->helperText(__('Z. B. Bildnachweise oder Hinweise zur Haftung.'))
                            ->toolbarButtons($toolbar)
                            ->maxLength(LegalRules::TEXT_MAX),
                        MarkdownEditor::make('privacy_intro')
                            ->label(__('Text am Anfang der Datenschutzerklärung'))
                            ->toolbarButtons($toolbar)
                            ->maxLength(LegalRules::TEXT_MAX),
                        MarkdownEditor::make('privacy_extra')
                            ->label(__('Text am Ende der Datenschutzerklärung'))
                            ->helperText(__('Z. B. weitere Dienste oder Verarbeitungen, die die Vorlage nicht kennt.'))
                            ->toolbarButtons($toolbar)
                            ->maxLength(LegalRules::TEXT_MAX),
                    ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('Speichern'))->submit('save'),
                        Action::make('viewImprint')
                            ->label(__('Impressum ansehen'))
                            ->color('gray')
                            ->url(route('legal.imprint'), shouldOpenInNewTab: true)
                            ->visible(fn (): bool => app(LegalPages::class)->isComplete()),
                        Action::make('viewPrivacy')
                            ->label(__('Datenschutzerklärung ansehen'))
                            ->color('gray')
                            ->url(route('legal.privacy'), shouldOpenInNewTab: true)
                            ->visible(fn (): bool => app(LegalPages::class)->isComplete()),
                        Action::make('viewTerms')
                            ->label(fn (): string => app(LegalPages::class)->termsPublished() ? __('Nutzungsbedingungen ansehen') : __('Entwurf der Nutzungsbedingungen ansehen'))
                            ->color('gray')
                            ->url(route('legal.terms'), shouldOpenInNewTab: true)
                            ->visible(fn (): bool => app(LegalPages::class)->isComplete()),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        app(LegalPages::class)->save($this->form->getState());

        Notification::make()->title(__('Angaben gespeichert'))->success()->send();
    }
}
