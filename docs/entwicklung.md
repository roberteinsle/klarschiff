# Entwicklung

Stack: PHP 8.5, Laravel 13, Filament 5, Blade und Tailwind CSS 4, PostgreSQL 18, Tests mit Pest. Die gemeinsamen Regeln stehen in [STANDARDS.md](STANDARDS.md), die Projektregeln in [CLAUDE.md](../CLAUDE.md).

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

Siehe [branding.md](branding.md).

## Doku

Jede Änderung zieht die passende Seite in `docs/` im selben Commit nach, siehe [Regel für diese Doku](README.md#regel-für-diese-doku).
