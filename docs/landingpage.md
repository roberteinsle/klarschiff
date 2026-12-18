# Landingpage

Die Startseite `/` (Route `home`) stellt Klarschiff Besuchern vor, die nicht angemeldet sind. Eine Registrierung gibt es noch nicht; die Seite sagt das ausdrücklich und bietet nur „Anmelden“ für Personen mit Konto an. Angemeldete sehen statt „Anmelden“ den Link „Zur App“.

## Inhalt

1. Kopf mit Logo und „Anmelden“
2. Einstieg: „Klar Schiff für den nächsten Gast.“, kurze Beschreibung, Hinweis auf die noch geschlossene Registrierung, daneben ein Handy mit einer Beispiel-Checkliste
3. So funktioniert es: Schicht einstellen, Schicht übernehmen, Checkliste abhaken; Fertigmeldung „bereit für den nächsten Gast“
4. Für Vermieter und für Reinigungskräfte
5. Merkmale: fürs Handy gemacht, Fotos als Nachweis, mehrere Vermieter, datensparsam
6. Open Source (AGPL-3.0) mit Link zum Quellcode
7. Fuß mit Impressum und Datenschutz

Die Seite verspricht nur, was es gibt oder fest geplant ist. Texte folgen dem Ton aus [design.md](design.md#8-sprache-und-ton): „du“, kurze Sätze, keine Ausrufezeichen.

## Einstellungen

| Variable | Wirkung |
|---|---|
| `LANDING_IMPRINT_URL` | Link „Impressum“ im Fuß. Ohne Wert kein Link |
| `LANDING_PRIVACY_URL` | Link „Datenschutz“ im Fuß. Ohne Wert kein Link |
| `LANDING_SOURCE_URL` | Link „Quellcode ansehen“, Standard ist das GitHub-Repository |

Für eine öffentlich erreichbare Installation in Deutschland sind Impressum und Datenschutzerklärung Pflicht. Beides gehört nicht ins Repository, sondern wird als Adresse über die Umgebungsvariablen gesetzt.

## Technik

- View: `resources/views/landing.blade.php`, eigenes HTML-Dokument mit Open-Graph-Angaben und dem Social-Bild `public/images/social-preview.png`
- Styles: `resources/css/app.css` (Komponenten wie `btn-primary`, `card`) auf den Tokens aus `resources/css/theme.css`
- Rate-Limit: 60 Aufrufe pro Minute und IP
- Keine externen Ressourcen: Schriften kommen aus `@fontsource`, keine CDNs
- Tests: `tests/Feature/LandingPageTest.php`
