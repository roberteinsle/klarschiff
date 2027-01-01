# Landingpage

Die Startseite `/` (Route `home`) stellt Klarschiff Besuchern vor, die nicht angemeldet sind. Sie führt zu zwei Wegen: eine [Einladung](Einladungen.md) anfragen oder Klarschiff selbst hosten. Steht die Registrierung auf „Offen“, heißt der erste Weg „Konto anlegen“, bei „Geschlossen“ fehlt er. Angemeldete sehen statt „Anmelden“ den Link „Zur App“ und kein Angebot für ein Konto.

## Inhalt

1. Kopf mit Logo und „Anmelden“
2. Einstieg auf Marineblau über die volle Breite: „Klar Schiff für den nächsten Gast.“, kurze Beschreibung, die Knöpfe „Einladung anfragen“ und „Selbst hosten“, daneben ein Handy mit einer Beispiel-Checkliste, unten eine gezeichnete Hafenszene (beleuchtete Fenster in Lime stehen für fertige Wohnungen)
3. So funktioniert es: Schicht einstellen, Schicht übernehmen, Checkliste abhaken; Fertigmeldung „bereit für den nächsten Gast“
4. Für Vermieter und für Reinigungskräfte
5. Merkmale: fürs Handy gemacht, Fotos als Nachweis, mehrere Vermieter, datensparsam
6. Häufige Fragen: was es ist, Kosten, Registrierung, selbst hosten, Installation, Fertigmeldung, Kalender, Vermittlung
7. Zwei Wege: „Einladung anfragen“ (Formular) und „Selbst hosten“ (Anleitung für Server und Coolify, Installation von Klarschiff und Quellcode, AGPL-3.0)
8. Fuß mit Impressum und Datenschutz (sobald unter Admin → Rechtliches ausgefüllt, siehe [Impressum und Datenschutz](Impressum-und-Datenschutz.md))

Die Seite verspricht nur, was es gibt oder fest geplant ist. Texte folgen dem Ton aus [design.md](https://github.com/roberteinsle/klarschiff/blob/main/docs/design.md#8-sprache-und-ton): „du“, kurze Sätze, keine Ausrufezeichen.

## Einstellungen

| Variable | Wirkung |
|---|---|
| `LANDING_SOURCE_URL` | Link „Code auf GitHub“, Standard ist das GitHub-Repository |
| `LANDING_SERVER_GUIDE_URL` | Link „Server einrichten“, Standard ist die [gemeinsame Anleitung für Server und Coolify](https://www.einsle.com/selbst-hosten) |
| `LANDING_INSTALL_URL` | Link „Klarschiff installieren“, Standard ist die Seite [Installation](Installation.md) in diesem Wiki |

Impressum und Datenschutzerklärung pflegt der Plattform-Admin im Admin-Bereich, siehe [Impressum und Datenschutz](Impressum-und-Datenschutz.md).

## Suchmaschinen und KI-Assistenten

- `/sitemap.xml` nennt die öffentlichen Seiten: die Startseite, das Formular `/einladung` (außer bei geschlossener Registrierung) und, sobald unter Admin → Rechtliches ausgefüllt, Impressum und Datenschutz mit dem Datum der letzten Änderung, dazu die Nutzungsbedingungen, sobald sie veröffentlicht sind. Die Anmeldeseite fehlt absichtlich, sie steht auf `noindex`.
- `/robots.txt` erlaubt alles und verweist auf die Sitemap.
- `/llms.txt` fasst Klarschiff für KI-Assistenten zusammen: Kurzbeschreibung, häufige Fragen, Links.
- Schema.org-Daten (JSON-LD) auf der Startseite: Website, Web-App, häufige Fragen und, sobald unter Admin → Rechtliches ausgefüllt, der Name des Betreibers. Einen Preis nennen sie nicht, weil es keinen öffentlichen gibt.
- Titel, Beschreibung, Fragen, Schema.org und `llms.txt` stehen gemeinsam in `App\Services\LandingContent`. Ändert sich eine Funktion (zum Beispiel Registrierung, Benachrichtigung oder Kalender), dort die Antwort anpassen.
- Jede öffentliche Seite hat Beschreibung, feste Adresse (`canonical`) und Linkvorschau mit Bild; das erledigt das Layout `x-layouts.public`.
- Alle Dateien entstehen beim Aufruf mit der Adresse aus `APP_URL`. Nach einem Umzug auf eine andere Domain stimmen sie von selbst. Feste Dateien `public/robots.txt` oder `public/llms.txt` darf es nicht geben, sie würden die erzeugten verdecken.
- Neue öffentliche Seiten in `App\Http\Controllers\SitemapController` und `LandingContent::llmsText` ergänzen.

## Technik

- View: `resources/views/landing.blade.php` im Layout `x-layouts.public` (Kopf, Fuß mit Rechtslinks, Open-Graph-Angaben) und dem Social-Bild `public/images/social-preview.png`
- Hafenszene: `resources/views/components/landing/harbor-scene.blade.php`, reines SVG in den Design-Tokens, keine Bilddatei; für Screenreader ausgeblendet
- Styles: `resources/css/app.css` (Komponenten wie `btn-primary`, `card`) auf den Tokens aus `resources/css/theme.css`
- Rate-Limit: 60 Aufrufe pro Minute und IP
- Keine externen Ressourcen: Schriften kommen aus `@fontsource`, keine CDNs
- Tests: `tests/Feature/LandingPageTest.php`, `tests/Feature/SitemapTest.php`
