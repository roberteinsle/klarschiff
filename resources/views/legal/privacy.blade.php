{{-- Privacy policy template (Markdown), structure from EinsleCMS, content matching what Klarschiff
     actually does. Extend it when a module processes new personal data (photos, checklists …). --}}
@if ($d->has('privacy_intro'))
{!! $d->markdown('privacy_intro') !!}

@endif
## 1. Verantwortlicher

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
## 2. Überblick

Klarschiff organisiert die Reinigung von Ferienwohnungen: Vermieter stellen Putzschichten ein, Reinigungskräfte übernehmen sie und haken Checklisten ab. Wir verarbeiten personenbezogene Daten nur, soweit das für den Betrieb dieser Website und der App nötig ist. Wir binden keine Inhalte fremder Server ein (Schriften, Skripte und Bilder liegen auf unserem Server), verwenden keine Werbe- oder Analysedienste und geben keine Daten zu Werbezwecken weiter.

## 3. Hosting

@if ($d->has('hoster'))
Website und App werden bei folgendem Anbieter betrieben:

{!! $d->get('hoster') !!}

@else
Website und App werden auf einem Server unseres Hosting-Anbieters betrieben.

@endif
Mit dem Anbieter besteht ein Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO. Rechtsgrundlage ist unser berechtigtes Interesse an einem sicheren und zuverlässigen Betrieb (Art. 6 Abs. 1 lit. f DSGVO).

## 4. Server-Logfiles

Beim Aufruf einer Seite verarbeitet der Server technisch notwendige Daten: IP-Adresse, Datum und Uhrzeit, aufgerufene Adresse, Statuscode, übertragene Datenmenge, Referrer sowie Browser und Betriebssystem. Die Daten dienen der Auslieferung der Seiten und der Abwehr von Angriffen (Art. 6 Abs. 1 lit. f DSGVO) und werden nach spätestens {{ $logRetentionDays }} Tagen gelöscht, sofern sie nicht zur Aufklärung eines Sicherheitsvorfalls benötigt werden.

## 5. Cookies

Wir setzen nur technisch notwendige Cookies: ein Sitzungscookie, das die Anmeldung und Ihre Sitzung hält, und ein Cookie zum Schutz von Formularen vor Missbrauch (§ 25 Abs. 2 Nr. 2 TDDDG, Art. 6 Abs. 1 lit. f DSGVO). Sie werden beim Abmelden bzw. nach Ablauf der Sitzung gelöscht. Cookies für Werbung oder Statistik verwenden wir nicht.

## 6. Schriftarten

Die verwendeten Schriftarten werden von unserem eigenen Server geladen. Es wird dabei keine Verbindung zu Servern Dritter (etwa Google Fonts) aufgebaut.

## 7. Benutzerkonten

Ein Konto in Klarschiff legt ein Vermieter für sich und seine Reinigungskräfte an; eine freie Registrierung gibt es nicht. Gespeichert werden Name, E-Mail-Adresse, auf Wunsch Telefonnummer und Profilbild, die Rolle, die Firma des Vermieters, die zugewiesenen Wohnungen sowie der Zeitpunkt der letzten Anmeldung. Diese Daten sehen nur berechtigte Personen derselben Firma und die Betreiber der Plattform.

Die Daten verarbeiten wir, um die Zusammenarbeit zwischen Vermieter und Reinigungskräften zu ermöglichen (Art. 6 Abs. 1 lit. b DSGVO, bei Beschäftigten des Vermieters § 26 BDSG bzw. Art. 88 DSGVO). Sie bleiben gespeichert, solange das Konto besteht, und werden mit dem Konto gelöscht, soweit keine Aufbewahrungspflicht besteht.

## 8. Anmeldung

Die Anmeldung funktioniert ohne Passwort:

- **Link per E-Mail:** Wir schicken einen Anmeldelink an Ihre E-Mail-Adresse. Er gilt höchstens 15 Minuten und nur einmal. Wir speichern davon nur eine Prüfsumme, den Zeitpunkt und die IP-Adresse der Anforderung zum Schutz vor Missbrauch.
- **Passkey:** Richten Sie einen Passkey ein, speichern wir nur den öffentlichen Schlüssel und eine Bezeichnung des Geräts. Der private Schlüssel verlässt Ihr Gerät nicht.

Rechtsgrundlage ist die Bereitstellung des Kontos (Art. 6 Abs. 1 lit. b DSGVO) und unser berechtigtes Interesse an einer sicheren Anmeldung (Art. 6 Abs. 1 lit. f DSGVO).

## 9. E-Mails

Anmeldelinks und Benachrichtigungen verschicken wir per E-Mail. Dafür nutzen wir den E-Mail-Server des Vermieters, sofern er einen eingerichtet hat, sonst unseren eigenen. Verarbeitet werden dabei Ihre E-Mail-Adresse und der Inhalt der Nachricht.

## 10. Änderungsprotokoll

Änderungen an Firmen, Wohnungen und Konten halten wir in einem Protokoll fest: wer wann was geändert hat und von welcher IP-Adresse aus. Passwörter und andere Geheimnisse werden darin nicht gespeichert. Das Protokoll dient der Nachvollziehbarkeit und der Sicherheit (Art. 6 Abs. 1 lit. f DSGVO) und ist nur für Administratoren sichtbar.

## 11. Kontakt per E-Mail

Wenn Sie uns per E-Mail schreiben, verarbeiten wir Ihre Angaben, um Ihre Anfrage zu beantworten (Art. 6 Abs. 1 lit. b DSGVO bei Anfragen zu Verträgen, sonst lit. f). Wir löschen die Daten, sobald sie dafür nicht mehr erforderlich sind und keine gesetzlichen Aufbewahrungspflichten bestehen.

## 12. Ihre Rechte

Sie haben das Recht auf Auskunft (Art. 15 DSGVO), Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung der Verarbeitung (Art. 18), Datenübertragbarkeit (Art. 20) und Widerspruch gegen Verarbeitungen auf Grundlage von Art. 6 Abs. 1 lit. f DSGVO (Art. 21). Wenden Sie sich dazu an die oben genannte Adresse.

Sie können sich außerdem bei einer Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO), insbesondere in dem Bundesland Ihres Wohnorts oder unseres Sitzes.

@if ($d->has('privacy_extra'))
{!! $d->markdown('privacy_extra') !!}

@endif
@if ($date)
Stand: {{ $date }}
@endif
