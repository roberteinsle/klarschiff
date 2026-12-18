@docs/STANDARDS.md

# Klarschiff

Klarschiff organisiert die Reinigung von Ferienwohnungen: Putzschichten digital annehmen und Checklisten am Handy abhaken. Mandantenfähig, für mehrere Vermieter.

Die gemeinsamen Standards oben gelten vollständig. Hier steht nur, was für dieses Projekt dazukommt oder bewusst abweicht.

## Projekt

- Sichtbarkeit: öffentlich (geplant; keine Schlüssel, keine persönlichen Daten im Repo)
- Sprache der Oberfläche: Deutsch
- Design: verbindliche Vorgaben in `docs/design.md` (Farben, Schrift, Komponenten, Ton). Reinigungskräfte mobile-first, Vermieter mobil und Desktop.
- Erreichbarkeit: öffentlich → Admin-Bereich `/admin` hinter Cloudflare Access (empfohlen, nicht vorausgesetzt; die App prüft Rechte vollständig selbst)
- Deploy: automatisch per Webhook (`AUTO_DEPLOY=true`), Workflow `.github/workflows/build.yml`
- Queue und Scheduler: keine (`QUEUE_CONNECTION=sync`). Mailversand nach der Antwort über `defer()`; abgelaufene Anmeldelinks räumt der nächste Linkabruf auf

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

- Mandanten: `Company` → `Property` (Mietobjekt), `User` mit `company_id` und `role` (`App\Enums\UserRole`: `super_admin`, `company_admin`, `cleaner`). Super-Admins haben keine Firma.
- Zuweisung: Pivot `property_user` für einzelne Mietobjekte, `users.assigned_to_all_properties` für alle (auch künftige). Abfragen immer über `User::workableProperties()` bzw. `Property::cleaners()`, nie nur über die Pivot-Tabelle.
- Interne Felder (`role`, `company_id`, `is_active`, `assigned_to_all_properties`, `mail_settings.company_id`) sind nicht `$fillable`. Änderungen nur über `UserAdminService`, `PropertyService` bzw. die Create/Edit-Pages mit `forceFill`.
- Rechte: Policies in `app/Policies`; jede Filament-Resource filtert zusätzlich in `getEloquentQuery()` nach `company_id`. Neue Resources brauchen beides.
- Anmeldung: `MagicLinkService` (Links nach STANDARDS) und `laravel/passkeys` (Routen `/passkeys/*`, `/user/passkeys*`). Login-Seite `/anmelden` liegt außerhalb von Filament; das Panel hat kein eigenes Login. `User::canLogIn()` gilt für beide Wege.
- Mail: `MailerResolver` wählt SMTP der Firma → global (DB) → Env. Passwörter mit `encrypted`-Cast.
- Protokoll: `ActivityObserver` + `ActivityLogger` für Company, Property, User, MailSetting; Geheimnisse maskiert.
- Avatare auf der privaten Disk `local`, Auslieferung nur über `AvatarController` mit Policy. Standard-Avatar lokal (`InitialsAvatarProvider`), kein ui-avatars.com.
- Oberfläche außerhalb von Filament: Blade + Tailwind, Tokens in `resources/css/theme.css`, Layout `x-layouts.mobile`.

## Dokumentation

- `README.md` nach dem Vorbild von FamilyOS: Logo, Social-Bild, Schnellstart, Funktionstabelle, Datenschutz, Mitmachen, Lizenz (AGPL-3.0).
- Die Doku liegt in `docs/` (Einstieg `docs/README.md`), nicht in `handbuch/` und nicht im GitHub-Wiki. Jedes neue Modul bekommt eine Seite in `docs/` und eine Zeile in der Funktionstabelle der README; jede Änderung zieht die betroffene Seite im selben Commit nach, neue Umgebungsvariablen auch in `docs/installation.md`.
- Logo, Favicon, App-Icons und Social-Bild: `docs/branding.md`.

## Abweichungen von den Standards

- Doku in `docs/` statt `handbuch/`, kein GitHub-Wiki und kein `scripts/build-wiki.py` (Vorgabe des Maintainers).
