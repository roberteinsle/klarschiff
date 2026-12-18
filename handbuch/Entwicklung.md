# Entwicklung

Stack: PHP 8.5, Laravel 13, Filament 5, Blade und Tailwind CSS 4, PostgreSQL 18, Tests mit Pest. Die gemeinsamen Regeln stehen in [STANDARDS.md](https://github.com/roberteinsle/klarschiff/blob/main/docs/STANDARDS.md), die Projektregeln in [CLAUDE.md](https://github.com/roberteinsle/klarschiff/blob/main/CLAUDE.md).

## Codespace oder Devcontainer

1. Im Repository *Code → Codespaces → Create codespace on main* (oder lokal in VS Code „Reopen in Container“).
2. Der Container bringt PHP und PostgreSQL mit.
3. Nur beim allerersten Mal, solange noch kein `composer.json` existiert: `bin/init-laravel.sh`

## Lokal starten

```sh
cp .env.example .env              # ADMIN_EMAIL setzen
php artisan key:generate
php artisan migrate
php artisan serve                 # App auf http://localhost:8000
npm run dev                       # in einem zweiten Terminal
```

Ohne Devcontainer startet `docker compose up -d db` nur die Datenbank, `docker compose up -d --build` die App im Produktions-Image auf Port 8080.

Mails gehen lokal ins Log (`MAIL_MAILER=log`). Den Anmelde-Link findest du in `storage/logs/laravel.log`.

## Tests und Qualität

Vor jedem Commit:

```sh
vendor/bin/pint                   # Code-Stil
vendor/bin/phpstan analyse        # statische Analyse (Larastan)
vendor/bin/pest                   # Tests gegen PostgreSQL, Datenbank app_test
```

Tests laufen immer gegen PostgreSQL, nie gegen SQLite. Testdaten nur mit erfundenen Personen (Erika Mustermann, `example.com`).

## Logo und Bilder neu erzeugen

Siehe [Logo und Bildmarke](Logo-und-Bildmarke.md).

## Doku und Wiki

Die Doku für Betreiber, Benutzer und Entwickler liegt in [`handbuch/`](https://github.com/roberteinsle/klarschiff/tree/main/handbuch). Daraus erzeugt `scripts/build-wiki.py` das [GitHub-Wiki](https://github.com/roberteinsle/klarschiff/wiki); der Workflow `.github/workflows/wiki.yml` macht das bei jedem Push auf `main`, der `handbuch/` ändert. Das Wiki nie direkt bearbeiten.

- Jede Seite ist `handbuch/<Seite>.md`, der Dateiname wird zum Namen der Wiki-Seite (Bindestriche statt Leerzeichen). Die erste Überschrift `# …` ist der Titel; im Wiki fällt sie weg, weil GitHub den Seitennamen zeigt.
- Links zwischen Seiten als `[Text](Seite.md)`; im Wiki werden daraus Wiki-Links.
- Seitenleiste und Fuß: `handbuch/_Sidebar.md` und `handbuch/_Footer.md`. Eine neue Seite dort eintragen.
- Jedes neue Modul bekommt eine Seite und eine Zeile in der Funktionstabelle von `Home.md` und der README. Ändert sich eine Funktion, Einstellung oder Umgebungsvariable, wird die passende Seite im selben Commit angepasst; neue Umgebungsvariablen stehen in `Konfiguration.md`.
- Beispiele nur mit erfundenen Daten (Erika Mustermann, `example.com`).

Lokal ansehen: `python3 scripts/build-wiki.py /tmp/wiki` erzeugt die Seiten in einem Klon des Wikis (wird bei Bedarf geklont).
