@docs/STANDARDS.md

# Klarschiff

Klarschiff organisiert die Reinigung von Ferienwohnungen: Putzschichten digital annehmen und Checklisten am Handy abhaken. Mandantenfähig, für mehrere Vermieter.

Die gemeinsamen Standards oben gelten vollständig. Hier steht nur, was für dieses Projekt dazukommt oder bewusst abweicht.

## Projekt

- Sichtbarkeit: öffentlich (geplant; keine Schlüssel, keine persönlichen Daten im Repo)
- Sprache der Oberfläche: Deutsch
- Design: verbindliche Vorgaben in `docs/design.md` (Farben, Schrift, Komponenten, Ton). Reinigungskräfte mobile-first, Vermieter mobil und Desktop.
- Bei Arbeiten an der Oberfläche immer zuerst den Skill app-design-regeln laden. Er geht anderen Design-Skills vor.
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
- Schichten: `Shift` (Firma, Mietobjekt, optional `cleaner_id`, `status` aus `App\Enums\ShiftStatus`: `open`, `assigned`, `cancelled`). Zeiten in UTC, Formular und Anzeige in `Shift::TIMEZONE`. Alle Änderungen über `ShiftService`; Übernehmen atomar (`UPDATE … WHERE status = 'open'`), Recht dazu `ShiftPolicy::claim`.
- Übersicht: Kennzahlen-Widgets in `app/Filament/Widgets` (`ShiftStatsOverview`, `UpcomingShifts`), Zahlen und Rechte-Eingrenzung über `ShiftStatistics`.
- Checklisten: Vorlage `ChecklistItem` je Mietobjekt (`position`, optional Referenzfoto, `requires_photo`, `target_minutes` als Richtwert, `repeat_every` für Intervall-Aufgaben: nur in jeder n-ten Reinigung, gezählt über fertig gemeldete Schichten des Mietobjekts, `ChecklistService::cleaningNumber`; `reminder_minutes`/`reminder_text`: Erinnerung nach dem Abhaken, nur im Browser über `resources/js/checklist.js`, kein Server-Job); beim Öffnen kopiert `ChecklistService::start` sie in `ShiftChecklistItem` der Schicht; bis zum ersten Häkchen oder Foto wird die Kopie bei Änderungen der Vorlage erneuert, danach bleibt sie fest (Snapshot). `blocks_following` sperrt alle späteren Punkte, bis er erledigt ist (`ChecklistService::lockedBy`, serverseitig geprüft); `allows_defect` erlaubt eine Mängelmeldung am Punkt (`reportDefect`, zählt als erledigt, `ShiftChecklistItem::isDone`). Alle Änderungen über `ChecklistService`, Import über `ChecklistImporter` (Text oder ZIP). Abhaken nur die eingetragene Reinigungskraft (`ShiftPolicy::work`), nach `shifts.completed_at` gesperrt. Fotos auf der privaten Disk, Auslieferung über `ChecklistController` mit Policy.
- MCP: `App\Mcp\Servers\KlarschiffServer` (`laravel/mcp`, Route `/mcp` in `routes/ai.php`), V1 nur Checklisten-Vorlagen. Werkzeuge in `app/Mcp/Tools` (Basis `ChecklistTool`), Firma und Akteur nur aus dem Token (`McpAccess`), Änderungen über `ChecklistService`, jedes ändernde Werkzeug mit `dry_run`. Tokens `McpToken` (nur SHA-256), `McpTokenService`, Middleware `AuthenticateMcpToken`, Admin `McpTokenResource`; Token gilt nur, solange sein Ersteller aktiver Admin der Firma ist. Protokoll-Vermerk über `ActivityLogger::VIA` (Context).
- Rechte: Policies in `app/Policies`; jede Filament-Resource filtert zusätzlich in `getEloquentQuery()` nach `company_id`. Neue Resources brauchen beides.
- Anmeldung: `MagicLinkService` (Links nach STANDARDS) und `laravel/passkeys` (Routen `/passkeys/*`, `/user/passkeys*`). Login-Seite `/anmelden` liegt außerhalb von Filament; das Panel hat kein eigenes Login. `User::canLogIn()` gilt für beide Wege. `EnsureAccountIsActive` prüft es zusätzlich bei jedem Aufruf (Gruppe `web` und Filament-Panel) und meldet deaktivierte Konten ab.
- Einladungen: `InvitationRequest` (Formular `/einladung`), Ablauf nur über `InvitationService` (Anfrage nach der Antwort per `defer()`, Bestätigung der Adresse über `/einladung/bestaetigen/{token}`, erst danach Mail an die Admins; unbestätigte Anfragen zeigt der Admin-Bereich nicht; Einladung, Annahme legt Firma und Firmen-Admin an, `purge()` über Middleware `PurgeInvitationRequests` einmal täglich). Modus (`App\Enums\RegistrationMode`) und Name des Einladenden stehen in der DB (`RegistrationSettings`, Admin → Einladungen). Sonst legt nur `AdminBootstrapper` oder ein Admin Konten an. Nicht im `ActivityObserver`, sonst überleben die Daten die Löschung; `ActivityLogger` bekommt nur Ereignis und Nummer. `RegistrationSetting` wird beobachtet.
- Mail: `MailerResolver` wählt SMTP der Firma → global (DB) → Env. Passwörter mit `encrypted`-Cast.
- Protokoll: `ActivityObserver` + `ActivityLogger` für Company, Property, User, MailSetting, Shift, ChecklistItem, McpToken; Geheimnisse maskiert.
- Löschen: `AccountDeletionService` (Anfrage unter `/konto/loeschen`, `users.deletion_requested_at`; `erase()` läuft bei jeder Benutzer-Löschung und entfernt Personendaten aus dem Protokoll und die Avatar-Dateien). Fotodateien gehen mit Schicht und Mietobjekt (`ChecklistService::deletePhotosAfterCommit`). Deshalb Benutzer, Schichten und Mietobjekte nur über das Model löschen, nie per Query.
- Avatare auf der privaten Disk `local`, Auslieferung nur über `AvatarController` mit Policy. Standard-Avatar lokal (`InitialsAvatarProvider`), kein ui-avatars.com.
- Filament-Tabellen sind mobil bedienbar: erste Spalte `App\Filament\Tables\MobileSummary::make()` (nur unter `md`), alle übrigen Spalten mit `->visibleFrom(MobileSummary::BREAKPOINT)` (Ausnahme: kurze Status-Badges), Zeilenaktionen in einer `ActionGroup`. Neue Tabellen folgen dem Muster.
- Öffentliche Texte über die App (Titel, Beschreibung, häufige Fragen, Schema.org, `/llms.txt`) nur in `App\Services\LandingContent`; bei neuen Funktionen die Antworten dort nachziehen. Nur wahre Angaben, kein erfundener Preis.
- Oberfläche außerhalb von Filament: Blade + Tailwind, Tokens in `resources/css/theme.css`, Layout `x-layouts.mobile`. Rückfrage, bevor etwas verloren geht: `x-confirm-dialog` mit `data-confirm` am Formular und `resources/js/confirm.js`. Jeder absendende Knopf trägt `data-sending-text` (sperren und beschriften, `resources/js/sending.js`, geprüft in `SendingStateTest`).

## Dokumentation

- `README.md` nach dem Vorbild von FamilyOS: Logo, Social-Bild, Schnellstart, Funktionstabelle, Datenschutz, Mitmachen, Lizenz (AGPL-3.0).
- Die Doku ist das GitHub-Wiki. Quelle ist `handbuch/` (Einstieg `handbuch/Home.md`, Navigation `_Sidebar.md`); `scripts/build-wiki.py` erzeugt daraus das Wiki, `.github/workflows/wiki.yml` veröffentlicht es bei jedem Push auf `main`. Das Wiki nie von Hand bearbeiten.
- Jedes neue Modul bekommt eine Seite in `handbuch/`, einen Eintrag in `_Sidebar.md` und `Home.md` und eine Zeile in der Funktionstabelle der README; jede Änderung zieht die betroffene Seite im selben Commit nach, neue Umgebungsvariablen auch in `handbuch/Konfiguration.md`. Die Installationsanleitung (`handbuch/Installation.md`) beginnt mit UpCloud-Konto und Server.
- `docs/` enthält nur `design.md` und `STANDARDS.md`.
- Logo, Favicon, App-Icons und Social-Bild: `handbuch/Logo-und-Bildmarke.md`.

## Abweichungen von den Standards

- Der Link auf die gemeinsame Anleitung für Server und Coolify (`landing.server_guide_url`) zeigt auf eine Domain des Maintainers, mit dessen ausdrücklicher Freigabe. Selbst-Hoster ändern ihn über `LANDING_SERVER_GUIDE_URL`.
- `/mcp` liegt außerhalb von `/admin`, obwohl es Admin-Funktionen (Checklisten ändern) bietet: KI-Clients können Cloudflare Access nicht passieren. Schutz über Bearer-Token je Firma (nur Hash gespeichert, widerrufbar, Rate-Limit), Rechteprüfung wie im Admin.
