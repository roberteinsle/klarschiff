# Impressum und Datenschutz

Klarschiff erzeugt Impressum (`/impressum`), Datenschutzerklärung (`/datenschutz`) und Nutzungsbedingungen (`/nutzungsbedingungen`) aus den Angaben des Betreibers, wie EinsleCMS. Die Angaben liegen nur in der Datenbank, nie im Repository.

## Einrichten

1. Als Plattform-Admin im Admin-Bereich **Rechtliches** öffnen (`/admin/rechtliches`).
2. Betreiber eintragen: Name bzw. Firma, Straße, PLZ und Ort, E-Mail (Pflicht), dazu nach Bedarf Vertretung, Telefon, USt-IdNr., Registereintrag, Aufsichtsbehörde, berufsrechtliche Angaben, Verbraucherschlichtung.
3. Unter **Datenschutz** den Hosting-Anbieter, die Löschfrist der Server-Logs, ob die Seite über Cloudflare läuft (Standard: ja) und, falls benannt, die oder den Datenschutzbeauftragten eintragen.
4. Optional unter **Eigener Text** Markdown für Anfang und Ende beider Seiten (Überschriften mit `##`, Listen, Links, **fett**).
5. **Speichern.** Beide Seiten sind sofort sichtbar, ebenso die Links im Fuß der Startseite, der Anmeldeseite, der Handy-Ansicht und des Admin-Bereichs.

Solange die Pflichtfelder fehlen, antworten `/impressum` und `/datenschutz` mit 404 und es gibt keine Links.

Nur Plattform-Admins sehen die Seite; Firmen-Admins und Reinigungskräfte nicht. Jede Änderung steht im Aktivitätsprotokoll.

## Nutzungsbedingungen

Die Vorlage ist zuerst ein **Entwurf**: Unter `/nutzungsbedingungen` sehen ihn nur Plattform-Admins, alle anderen bekommen 404. Den Text lesen, am besten rechtlich prüfen lassen, bei Bedarf eigenen Text ergänzen und dann unter **Rechtliches → Nutzungsbedingungen veröffentlichen** einschalten. Danach ist die Seite öffentlich und überall neben dem Datenschutz verlinkt.

## Was die Datenschutzerklärung abdeckt

Die Vorlage beschreibt, was Klarschiff tatsächlich tut: Hosting, Cloudflare (abschaltbar), Server-Logs, technisch notwendige Cookies (Sitzung, Formularschutz), lokale Schriften, Benutzerkonten und ihre Löschung, Schichten und Checklisten mit Fotos und Mängeln, Zugang für KI-Assistenten (MCP), Anmeldung per Link und Passkey, E-Mail-Versand, Änderungsprotokoll, Kontakt und Betroffenenrechte. Die Vorlagen sind ein Ausgangspunkt und ersetzen keine Rechtsberatung.

**Für Entwickler:** Verarbeitet ein neues Modul weitere personenbezogene Daten , wird `resources/views/legal/privacy.blade.php` im selben Commit ergänzt und `LegalPages::PRIVACY_TEXT_DATE` auf das Datum gesetzt. Der „Stand“ der Seite ist das spätere von diesem Datum und der letzten Änderung der Angaben.

## Technik

- Angaben: Tabelle `legal_settings` (eine Zeile, JSON), Model `App\Models\LegalSetting`, Zugriff nur über `App\Services\Legal\LegalPages`
- Regeln: `App\Support\Legal\LegalRules`; Telefonnummern international über `App\Support\Legal\Phone`
- Vorlagen: `resources/views/legal/imprint.blade.php`, `privacy.blade.php` und `terms.blade.php` (Markdown); HTML aus Eingaben wird beim Rendern maskiert, unsichere Links fallen weg
- Admin-Seite: `App\Filament\Pages\ManageLegal`
- Rate-Limit: 60 Aufrufe pro Minute und IP
- Tests: `tests/Feature/LegalPagesTest.php`
