# Landingpage

Die Startseite `/` (Route `home`) stellt Klarschiff Besuchern vor, die nicht angemeldet sind. Eine Registrierung gibt es noch nicht; die Seite sagt das ausdrücklich und bietet nur „Anmelden“ für Personen mit Konto an. Angemeldete sehen statt „Anmelden“ den Link „Zur App“.

## Inhalt

1. Kopf mit Logo und „Anmelden“
2. Einstieg auf Marineblau über die volle Breite: „Klar Schiff für den nächsten Gast.“, kurze Beschreibung, Hinweis auf die noch geschlossene Registrierung, daneben ein Handy mit einer Beispiel-Checkliste, unten eine gezeichnete Hafenszene (beleuchtete Fenster in Lime stehen für fertige Wohnungen)
3. So funktioniert es: Schicht einstellen, Schicht übernehmen, Checkliste abhaken; Fertigmeldung „bereit für den nächsten Gast“
4. Für Vermieter und für Reinigungskräfte
5. Merkmale: fürs Handy gemacht, Fotos als Nachweis, mehrere Vermieter, datensparsam
6. Open Source (AGPL-3.0) mit Link zum Quellcode
7. Fuß mit Impressum und Datenschutz (sobald unter Admin → Rechtliches ausgefüllt, siehe [Impressum und Datenschutz](Impressum-und-Datenschutz.md))

Die Seite verspricht nur, was es gibt oder fest geplant ist. Texte folgen dem Ton aus [design.md](https://github.com/roberteinsle/klarschiff/blob/main/docs/design.md#8-sprache-und-ton): „du“, kurze Sätze, keine Ausrufezeichen.

## Einstellungen

| Variable | Wirkung |
|---|---|
| `LANDING_SOURCE_URL` | Link „Quellcode ansehen“, Standard ist das GitHub-Repository |

Impressum und Datenschutzerklärung pflegt der Plattform-Admin im Admin-Bereich, siehe [Impressum und Datenschutz](Impressum-und-Datenschutz.md).

## Suchmaschinen

- `/sitemap.xml` nennt die öffentlichen Seiten: die Startseite und, sobald unter Admin → Rechtliches ausgefüllt, Impressum und Datenschutz mit dem Datum der letzten Änderung, dazu die Nutzungsbedingungen, sobald sie veröffentlicht sind. Die Anmeldeseite fehlt absichtlich, sie steht auf `noindex`.
- `/robots.txt` erlaubt alles und verweist auf die Sitemap.
- Beide Dateien entstehen beim Aufruf mit der Adresse aus `APP_URL`. Nach einem Umzug auf eine andere Domain stimmen sie von selbst. Eine feste Datei `public/robots.txt` darf es nicht geben, sie würde die erzeugte verdecken.
- Neue öffentliche Seiten in `App\Http\Controllers\SitemapController` ergänzen.

## Technik

- View: `resources/views/landing.blade.php` im Layout `x-layouts.public` (Kopf, Fuß mit Rechtslinks) mit Open-Graph-Angaben und dem Social-Bild `public/images/social-preview.png`
- Hafenszene: `resources/views/components/landing/harbor-scene.blade.php`, reines SVG in den Design-Tokens, keine Bilddatei; für Screenreader ausgeblendet
- Styles: `resources/css/app.css` (Komponenten wie `btn-primary`, `card`) auf den Tokens aus `resources/css/theme.css`
- Rate-Limit: 60 Aufrufe pro Minute und IP
- Keine externen Ressourcen: Schriften kommen aus `@fontsource`, keine CDNs
- Tests: `tests/Feature/LandingPageTest.php`, `tests/Feature/SitemapTest.php`
