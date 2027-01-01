{{-- Privacy policy template (Markdown), structure from EinsleCMS, content matching what Klarschiff
     actually does. Extend it when a module processes new personal data, and move
     LegalPages::PRIVACY_TEXT_DATE along. Numbers come from $n, sections can be optional. --}}
@php($n = 0)
@if ($d->has('privacy_intro'))
{!! $d->markdown('privacy_intro') !!}

@endif
## {{ ++$n }}. Verantwortlicher

Verantwortlich für die Datenverarbeitung auf dieser Website und in der App Klarschiff ist:

{!! $d->lines('operator', 'street', 'postcode_city', 'country') !!}\
@if ($d->has('phone'))
Telefon: {!! $d->phone() !!}\
@endif
E-Mail: {!! $d->email() !!}

@if ($d->has('dpo'))
**Datenschutzbeauftragte(r):**\
{!! $d->get('dpo') !!}

@endif
## {{ ++$n }}. Überblick

Klarschiff organisiert die Reinigung von Ferienwohnungen: Vermieter stellen Putzschichten ein, Reinigungskräfte übernehmen sie und haken Checklisten ab. Wir verarbeiten personenbezogene Daten nur, soweit das für den Betrieb dieser Website und der App nötig ist. Schriften, Skripte und Bilder liegen auf unserem Server. Wir verwenden keine Werbe- oder Analysedienste und geben keine Daten zu Werbezwecken weiter.

## {{ ++$n }}. Hosting

@if ($d->has('hoster'))
Website und App werden bei folgendem Anbieter betrieben:

{!! $d->get('hoster') !!}

@else
Website und App werden auf einem Server unseres Hosting-Anbieters betrieben.

@endif
Mit dem Anbieter besteht ein Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO. Rechtsgrundlage ist unser berechtigtes Interesse an einem sicheren und zuverlässigen Betrieb (Art. 6 Abs. 1 lit. f DSGVO).

@if ($d->bool('cloudflare'))
## {{ ++$n }}. Cloudflare

Alle Aufrufe dieser Website und der App laufen über das Netz von Cloudflare, Inc., 101 Townsend St, San Francisco, CA 94107, USA. Cloudflare leitet die Aufrufe an unseren Server weiter, verschlüsselt die Verbindung und wehrt Angriffe ab. Dabei verarbeitet Cloudflare technisch notwendige Daten wie IP-Adresse, aufgerufene Adresse, Zeitpunkt und Browser sowie die übertragenen Inhalte.

Rechtsgrundlage ist unser berechtigtes Interesse an einem sicheren und schnellen Betrieb (Art. 6 Abs. 1 lit. f DSGVO). Daten können dabei in die USA übertragen werden. Cloudflare ist nach dem EU-U.S. Data Privacy Framework zertifiziert (Art. 45 DSGVO). Mehr dazu steht in der [Datenschutzerklärung von Cloudflare](https://www.cloudflare.com/privacypolicy/).

@endif
## {{ ++$n }}. Server-Logfiles

Beim Aufruf einer Seite verarbeitet der Server technisch notwendige Daten: IP-Adresse, Datum und Uhrzeit, aufgerufene Adresse, Statuscode, übertragene Datenmenge, Referrer sowie Browser und Betriebssystem. Die Daten dienen der Auslieferung der Seiten und der Abwehr von Angriffen (Art. 6 Abs. 1 lit. f DSGVO) und werden nach spätestens {{ $logRetentionDays }} Tagen gelöscht, sofern sie nicht zur Aufklärung eines Sicherheitsvorfalls benötigt werden.

## {{ ++$n }}. Cookies

Wir setzen nur technisch notwendige Cookies: ein Sitzungscookie, das die Anmeldung und Ihre Sitzung hält, und ein Cookie zum Schutz von Formularen vor Missbrauch (§ 25 Abs. 2 Nr. 2 TDDDG, Art. 6 Abs. 1 lit. f DSGVO). Sie werden beim Abmelden bzw. nach Ablauf der Sitzung gelöscht. Cookies für Werbung oder Statistik verwenden wir nicht.

## {{ ++$n }}. Schriftarten

Die verwendeten Schriftarten werden von unserem eigenen Server geladen. Es wird dabei keine Verbindung zu Servern Dritter (etwa Google Fonts) aufgebaut.

@if ($registration !== \App\Enums\RegistrationMode::Closed)
## {{ ++$n }}. {{ $registration === \App\Enums\RegistrationMode::Open ? 'Konto anlegen' : 'Einladung anfragen' }}

@if ($registration === \App\Enums\RegistrationMode::Open)
Vermieter können über ein Formular ein Konto anlegen. Dabei verarbeiten wir Vorname, Nachname, E-Mail-Adresse und, wenn Sie sie angeben, die Telefonnummer. An die E-Mail-Adresse schicken wir einen Link, mit dem das Konto entsteht.
@else
Vermieter können über ein Formular eine Einladung anfragen. Dabei verarbeiten wir Vorname, Nachname, E-Mail-Adresse, Ihren Text und, wenn Sie sie angeben, die Telefonnummer. Zuerst schicken wir einen Link an Ihre E-Mail-Adresse, mit dem Sie bestätigen, dass die Adresse Ihnen gehört. Wir speichern, wann Sie das getan haben. Erst danach bekommen die Betreiber der Plattform Ihre Anfrage, und Sie erhalten eine E-Mail über den Eingang. Die Angaben sehen nur die Betreiber der Plattform. Sie bekommen eine E-Mail mit Ihrem Namen und entscheiden dann über die Anfrage. Bei einer Zusage schicken wir einen Link an Ihre E-Mail-Adresse, mit dem das Konto entsteht.
@endif

Jeder Link gilt {{ \App\Services\Registration\InvitationService::validDays() }} Tage und nur einmal; gespeichert wird davon nur eine Prüfsumme. Rechtsgrundlage ist die Anbahnung des Nutzungsverhältnisses (Art. 6 Abs. 1 lit. b DSGVO). Anfragen löschen wir {{ \App\Services\Registration\InvitationService::retentionDays() }} Tage, nachdem sie abgelehnt oder angenommen wurden oder der Einladungslink abgelaufen ist.{{ $registration === \App\Enums\RegistrationMode::Invite ? ' Bestätigen Sie Ihre E-Mail-Adresse nicht, löschen wir die Anfrage, sobald der Bestätigungslink abgelaufen ist.' : '' }} Offene Anfragen bleiben bis zur Entscheidung gespeichert; auf Wunsch löschen wir sie sofort.

@endif
## {{ ++$n }}. Benutzerkonten

Das Konto eines Vermieters entsteht {{ $registration === \App\Enums\RegistrationMode::Open ? 'über das Formular' : 'auf Einladung' }} oder wird von den Betreibern der Plattform angelegt. Konten für Reinigungskräfte legt der Vermieter an. Gespeichert werden Name, E-Mail-Adresse, auf Wunsch Telefonnummer und Profilbild, die Rolle, die Firma des Vermieters, die zugewiesenen Wohnungen sowie der Zeitpunkt der letzten Anmeldung. Haben Sie die Löschung angefragt, speichern wir auch den Zeitpunkt der Anfrage. Diese Daten sehen nur berechtigte Personen derselben Firma und die Betreiber der Plattform.

Die Daten verarbeiten wir, um die Zusammenarbeit zwischen Vermieter und Reinigungskräften zu ermöglichen (Art. 6 Abs. 1 lit. b DSGVO, bei Beschäftigten des Vermieters § 26 BDSG bzw. Art. 88 DSGVO). Sie bleiben gespeichert, solange das Konto besteht, und werden mit dem Konto gelöscht, soweit keine Aufbewahrungspflicht besteht.

Die Löschung können Sie in der App unter „Konto löschen“ anfragen. Ihr Vermieter oder der Betreiber löscht dann das Konto. Damit verschwinden Name, E-Mail-Adresse, Telefonnummer, Profilbild, Passkeys und Anmeldelinks, auch aus den Einträgen des Änderungsprotokolls zu Ihrem Konto.

## {{ ++$n }}. Schichten und Checklisten

Zu jeder Schicht speichern wir Wohnung, Beginn und Ende, die eingetragene Reinigungskraft und wann sie die Schicht übernommen hat. In der Checkliste halten wir fest, wer welchen Punkt wann erledigt hat, dazu Fotos vom Ergebnis, gemeldete Mängel (Text und Foto), Bemerkungen und den Zeitpunkt der Fertigmeldung. Fotos speichern wir so, wie das Handy sie sendet. Sie können Aufnahmezeit, Gerät und, je nach Einstellung des Handys, den Aufnahmeort enthalten.

Diese Daten sehen die eingetragene Reinigungskraft, die Admins des Vermieters und die Betreiber der Plattform. Offene Schichten sehen alle Reinigungskräfte, die für die Wohnung zuständig sind. Die Daten dienen dazu, die Reinigung zu organisieren und nachzuweisen (Art. 6 Abs. 1 lit. b und f DSGVO, bei Beschäftigten des Vermieters § 26 BDSG bzw. Art. 88 DSGVO).

Sie bleiben gespeichert, bis der Vermieter die Schicht oder die Wohnung löscht. Wird das Konto einer Reinigungskraft gelöscht, bleiben ihre früheren Schichten ohne ihren Namen erhalten.

## {{ ++$n }}. Zugang für KI-Assistenten

Ein Vermieter kann einem KI-Assistenten wie Claude einen Zugang zu seinen Checklisten geben. Der Assistent kann darüber nur Namen und Orte der Wohnungen sowie die Vorlagen der Checklisten lesen und die Vorlagen ändern. Konten, Schichten, Fotos und Mängel sind darüber nicht erreichbar. Was der Assistent liest, verarbeitet auch dessen Anbieter; den wählt der Vermieter selbst. Wir speichern zum Zugang eine Bezeichnung, eine Prüfsumme des Schlüssels, wer ihn erzeugt hat und wann er zuletzt benutzt wurde.

## {{ ++$n }}. Anmeldung

Die Anmeldung funktioniert ohne Passwort:

- **Link per E-Mail:** Wir schicken einen Anmeldelink an Ihre E-Mail-Adresse. Er gilt höchstens 15 Minuten und nur einmal. Wir speichern davon nur eine Prüfsumme, den Zeitpunkt und die IP-Adresse der Anforderung zum Schutz vor Missbrauch.
- **Passkey:** Richten Sie einen Passkey ein, speichern wir nur den öffentlichen Schlüssel und eine Bezeichnung des Geräts. Der private Schlüssel verlässt Ihr Gerät nicht.

Rechtsgrundlage ist die Bereitstellung des Kontos (Art. 6 Abs. 1 lit. b DSGVO) und unser berechtigtes Interesse an einer sicheren Anmeldung (Art. 6 Abs. 1 lit. f DSGVO).

## {{ ++$n }}. E-Mails

Anmeldelinks und Benachrichtigungen verschicken wir per E-Mail. Dafür nutzen wir den E-Mail-Server des Vermieters, sofern er einen eingerichtet hat, sonst unseren eigenen. Verarbeitet werden dabei Ihre E-Mail-Adresse und der Inhalt der Nachricht. Fragen Sie die Löschung Ihres Kontos an, bekommen die zuständigen Admins eine E-Mail mit Ihrem Namen.

## {{ ++$n }}. Änderungsprotokoll

Änderungen an Firmen, Wohnungen, Konten, Schichten, Checklisten und Zugängen halten wir in einem Protokoll fest: wer wann was geändert hat und von welcher IP-Adresse aus. Auch gemeldete Mängel und Fertigmeldungen stehen darin. Passwörter und andere Geheimnisse werden darin nicht gespeichert. Das Protokoll dient der Nachvollziehbarkeit und der Sicherheit (Art. 6 Abs. 1 lit. f DSGVO) und ist nur für Administratoren sichtbar. Wird ein Konto gelöscht, bleiben die Einträge ohne Namen und Kontaktdaten der Person bestehen.

## {{ ++$n }}. Kontakt per E-Mail

Wenn Sie uns per E-Mail schreiben, verarbeiten wir Ihre Angaben, um Ihre Anfrage zu beantworten (Art. 6 Abs. 1 lit. b DSGVO bei Anfragen zu Verträgen, sonst lit. f). Wir löschen die Daten, sobald sie dafür nicht mehr erforderlich sind und keine gesetzlichen Aufbewahrungspflichten bestehen.

## {{ ++$n }}. Ihre Rechte

Sie haben das Recht auf Auskunft (Art. 15 DSGVO), Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung der Verarbeitung (Art. 18), Datenübertragbarkeit (Art. 20) und Widerspruch gegen Verarbeitungen auf Grundlage von Art. 6 Abs. 1 lit. f DSGVO (Art. 21). Wenden Sie sich dazu an die oben genannte Adresse.

Sie können sich außerdem bei einer Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO), insbesondere in dem Bundesland Ihres Wohnorts oder unseres Sitzes.

@if ($d->has('privacy_extra'))
{!! $d->markdown('privacy_extra') !!}

@endif
@if ($date)
Stand: {{ $date }}
@endif
