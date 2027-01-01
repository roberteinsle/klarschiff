<div align="center">
<img src="public/favicon.svg" width="120" alt="Klarschiff"/>

# Klarschiff
### Klar Schiff für den nächsten Gast

[![Wiki](https://img.shields.io/badge/Doku-Wiki-102C40)](https://github.com/roberteinsle/klarschiff/wiki)
[![Status](https://img.shields.io/badge/Status-in%20Entwicklung-5A6B78)](https://github.com/roberteinsle/klarschiff/issues)
[![Lizenz](https://img.shields.io/badge/Lizenz-AGPL--3.0-blue)](LICENSE)

<img src="public/images/social-preview.png" width="720" alt="Klarschiff: Klar Schiff für den nächsten Gast. Eine Handy-Checkliste für die Wohnung Seeblick, drei von fünf Punkten erledigt."/>

</div>

---

Klarschiff organisiert die Reinigung von Ferienwohnungen. Vermieter stellen Putzschichten aus ihren Gästewechseln ein, Reinigungskräfte übernehmen sie auf dem Handy mit einem Tipp. Eine Checkliste pro Wohnung führt durch die Reinigung, mit Häkchen und auf Wunsch mit Fotos. Am Ende meldet Klarschiff: „Die Wohnung ist bereit für den nächsten Gast.“ Schluss mit Zettelwirtschaft im Gruppenchat, dafür klare Zuständigkeiten und nachvollziehbare Qualität.

Klarschiff ist mandantenfähig: Eine Installation bedient mehrere Vermieter, jeder sieht nur seine eigenen Wohnungen, Schichten und Reinigungskräfte.

> **Stand:** Klarschiff ist in Entwicklung. Die erste Version umfasst Schichten und Checklisten; was schon fertig ist, steht in der [Doku](https://github.com/roberteinsle/klarschiff/wiki).

## Installation & Schnellstart

**Selbst betreiben:** Klarschiff kommt als ein Docker-Image (`ghcr.io/roberteinsle/klarschiff`) und braucht eine Domain mit HTTPS, eine PostgreSQL-18-Datenbank und ein SMTP-Konto für die Anmelde-Links. Ein kleiner Server reicht.

Noch kein Server? Die **[gemeinsame Anleitung für Server und Coolify](https://www.einsle.com/selbst-hosten)** richtet beides ein. Danach führt die **[Installationsanleitung im Wiki](https://github.com/roberteinsle/klarschiff/wiki/Installation)** Schritt für Schritt durch Klarschiff selbst:

1. PostgreSQL 18 bereitstellen (in Coolify als eigene Ressource).
2. [`deploy/docker-compose.coolify.yml`](deploy/docker-compose.coolify.yml) als Docker-Compose-Anwendung anlegen.
3. Umgebungsvariablen setzen, mindestens `APP_IMAGE`, `APP_KEY`, `APP_URL`, `ADMIN_EMAIL`, `DB_*` und `MAIL_*` ([Konfiguration](https://github.com/roberteinsle/klarschiff/wiki/Konfiguration)).
4. Deployen und mit dem Link anmelden, der an `ADMIN_EMAIL` geht.

Updates sind ein neuer Image-Tag; die Datenbank wird beim Start automatisch migriert. Vorher ein Backup machen ([Backups](https://github.com/roberteinsle/klarschiff/wiki/Installation#10-sicherungen-im-blick-behalten)).

## So funktioniert's

Der Vermieter legt seine Wohnungen an und hinterlegt für jede eine Checkliste. Aus jedem Gästewechsel wird eine Putzschicht. Reinigungskräfte sehen offene Schichten auf dem Handy, übernehmen sie und haken die Checkliste vor Ort ab. Sobald alle Pflichtpunkte erledigt sind, erfährt der Vermieter, dass die Wohnung bereit ist.

- **Fürs Handy gemacht:** große Tippflächen, Hauptaktion unten, untere Tab-Leiste.
- **Klar und ruhig:** viel Weiß, Marineblau, Lime nur für „erledigt“.
- **Datensparsam:** keine Werbung, kein Tracking, keine externen Schriften, keine Passwörter. Anmeldung per Passkey oder Link per E-Mail.

## Funktionen

| Bereich | Was es kann |
|---|---|
| [Schichten](https://github.com/roberteinsle/klarschiff/wiki/Schichten) | Vermieter legen Putzschichten an (Wohnung, Datum, Uhrzeit, optional Person), ändern oder sagen sie ab; Reinigungskräfte übernehmen offene Schichten mit einem Tipp |
| [Checklisten](https://github.com/roberteinsle/klarschiff/wiki/Checklisten) | Checkliste pro Wohnung mit Abschnitten, Referenzfotos, Fotopflicht, Pflicht-Reihenfolge und Mängelmeldung am Punkt, sortierbar, aus anderer Wohnung übernehmen oder aus Datei importieren; Reinigungskräfte haken in ihrer Schicht am Handy ab |
| [MCP für Claude](https://github.com/roberteinsle/klarschiff/wiki/MCP) | Checklisten per KI-Assistent lesen und ändern („nach dem Bad noch Handtuchhalter prüfen“): Zugang je Firma im Admin erzeugen und widerrufen, Vorschau vor jeder Änderung, alles im Protokoll |
| Fertigmeldung | „Wohnung ist bereit“ erst, wenn alles erledigt ist; der Vermieter sieht Häkchen mit Uhrzeit, Fotos und gemeldete Mängel (Benachrichtigung folgt) |
| Vermieter-Übersicht | Alle Wohnungen mit nächstem Gästewechsel, zuständiger Person und Status |
| Mandanten | Mehrere Vermieter auf einer Installation, strikt getrennte Daten; Firmen, Mietobjekte, Firmen-Admins und Reinigungskräfte mit Zuweisung zu einzelnen oder allen Wohnungen |
| Anmeldung | Passkeys und einmalige Links per E-Mail, keine Passwörter |
| [Landingpage](https://github.com/roberteinsle/klarschiff/wiki/Landingpage) | Öffentliche Startseite mit zwei Wegen: Einladung anfragen oder selbst hosten |
| [Einladungen](https://github.com/roberteinsle/klarschiff/wiki/Einladungen) | Vermieter fragen ein Konto an und bestätigen ihre E-Mail-Adresse, der Betreiber lädt ein oder lehnt ab; Registrierung wahlweise offen, nur mit Einladung oder geschlossen |
| [Impressum & Datenschutz](https://github.com/roberteinsle/klarschiff/wiki/Impressum-und-Datenschutz) | Angaben des Betreibers im Admin, daraus Impressum, Datenschutzerklärung und Nutzungsbedingungen; Löschung des eigenen Kontos in der App anfragen |
| E-Mail-Versand | SMTP-Zugang global und je Firma, Passwörter verschlüsselt, Testmail per Knopfdruck |

Alle Details, jede Seite und jede Einstellung stehen in der **[Doku](https://github.com/roberteinsle/klarschiff/wiki)**.

## Datenschutz & Sicherheit

Klarschiff speichert die Daten nur auf dem Server der jeweiligen Installation, in einer eigenen PostgreSQL-Datenbank. Es gibt keine Telemetrie, keine Werbung und keine externen Ressourcen; Schriften werden selbst ausgeliefert. Fotos liegen auf einer privaten Ablage und sind nur mit Berechtigung abrufbar.

Jede Änderung durchläuft Tests (PostgreSQL), Code-Stil-Prüfung, statische Analyse, eine Abhängigkeitsprüfung, einen Secret-Scan und einen Image-Scan, bevor ein Image veröffentlicht wird. Sicherheitslücken bitte nicht in einem öffentlichen Issue melden, sondern über [Private vulnerability reporting](https://github.com/roberteinsle/klarschiff/security/advisories/new).

## Mitmachen

Ideen, Wünsche und Fehler gern als [Issue](https://github.com/roberteinsle/klarschiff/issues/new).

**Für Entwickler:** PHP 8.5, Laravel 13, Filament 5, Blade und Tailwind CSS 4, PostgreSQL 18, Tests mit Pest. Das Repository öffnet sich fertig eingerichtet im Devcontainer oder in GitHub Codespaces:

```sh
cp .env.example .env              # ADMIN_EMAIL setzen
php artisan key:generate
php artisan migrate
php artisan serve                 # und in einem zweiten Terminal: npm run dev
vendor/bin/pest                   # Tests (PostgreSQL, Datenbank app_test)
```

Lokal landen Mails und Anmelde-Links in `storage/logs/laravel.log`. Architektur und Projektregeln stehen in [CLAUDE.md](CLAUDE.md), die Entwicklungsumgebung in [docs/entwicklung.md](https://github.com/roberteinsle/klarschiff/wiki/Entwicklung), Logo und Farben in [docs/design.md](docs/design.md) und [docs/branding.md](docs/branding.md).

## Links

- **Doku:** [Übersicht](https://github.com/roberteinsle/klarschiff/wiki) · [Installation](https://github.com/roberteinsle/klarschiff/wiki/Installation) · [Entwicklung](https://github.com/roberteinsle/klarschiff/wiki/Entwicklung)
- **Fehler und Wünsche:** [Issues](https://github.com/roberteinsle/klarschiff/issues)

## Lizenz

Klarschiff ist freie Software unter der [GNU Affero General Public License v3.0](LICENSE). Du darfst es kostenlos nutzen, anpassen und weitergeben. Wer eine veränderte Fassung anderen über ein Netzwerk anbietet, muss deren Quellcode ebenfalls unter der AGPL-3.0 veröffentlichen.
