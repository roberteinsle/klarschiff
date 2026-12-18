@docs/STANDARDS.md

# Klarschiff

Klarschiff organisiert die Reinigung von Ferienwohnungen: Putzschichten digital annehmen und Checklisten am Handy abhaken. Mandantenfähig, für mehrere Vermieter.

Die gemeinsamen Standards oben gelten vollständig. Hier steht nur, was für dieses Projekt dazukommt oder bewusst abweicht.

## Projekt

- Sichtbarkeit: öffentlich (geplant; keine Schlüssel, keine persönlichen Daten im Repo)
- Sprache der Oberfläche: Deutsch
- Design: verbindliche Vorgaben in `docs/design.md` (Farben, Schrift, Komponenten, Ton). Reinigungskräfte mobile-first, Vermieter mobil und Desktop.
- Erreichbarkeit: <öffentlich → Admin-Bereich `/admin` hinter Cloudflare Access / nur im Tailnet>
- Deploy: automatisch per Webhook (`AUTO_DEPLOY=true`)<, oder Begründung für manuell>
- Queue und Scheduler: <keine (QUEUE_CONNECTION=sync) / Worker und Scheduler in deploy/docker-compose.coolify.yml>

## Befehle

```bash
bin/init-laravel.sh        # nur einmal: Laravel 13, Filament 5, Pest, Larastan in die Vorlage installieren
php artisan serve          # App (plus: npm run dev)
vendor/bin/pest            # Tests (PostgreSQL, Datenbank app_test)
vendor/bin/pint            # Code-Stil
vendor/bin/phpstan analyse # statische Analyse
```

Slash-Commands: `/login-audit` prüft und härtet den Login-Flow.

## Architektur

<Module, Registries, wichtige Services und Regeln, die man leicht bricht.>

## Dokumentation

- `README.md` nach dem Vorbild von FamilyOS: Logo, Social-Bild, Schnellstart, Funktionstabelle, Datenschutz, Mitmachen, Lizenz (AGPL-3.0).
- Die Doku liegt in `docs/` (Einstieg `docs/README.md`), nicht in `handbuch/` und nicht im GitHub-Wiki. Jedes neue Modul bekommt eine Seite in `docs/` und eine Zeile in der Funktionstabelle der README; jede Änderung zieht die betroffene Seite im selben Commit nach, neue Umgebungsvariablen auch in `docs/installation.md`.
- Logo, Favicon, App-Icons und Social-Bild: `docs/branding.md`.

## Abweichungen von den Standards

- Doku in `docs/` statt `handbuch/`, kein GitHub-Wiki und kein `scripts/build-wiki.py` (Vorgabe des Maintainers).
