# Installation

Klarschiff läuft als ein Docker-Image, `ghcr.io/roberteinsle/klarschiff`. GitHub Actions baut und prüft das Image bei jedem Push auf `main`; der Server holt es nur und baut nie selbst.

## Voraussetzungen

- Ein Server mit Docker, zum Beispiel mit [Coolify](https://coolify.io) (empfohlen) oder nur Docker Compose
- Eine Domain mit HTTPS (Coolify holt das Zertifikat selbst)
- PostgreSQL 18 als eigene Datenbank
- Ein SMTP-Konto, über das Klarschiff Anmelde-Links und Benachrichtigungen verschickt

## Mit Coolify

1. **Datenbank anlegen:** In Coolify eine neue Ressource *PostgreSQL 18* anlegen. Datenbankname, Benutzer und Passwort notieren. Den internen Hostnamen findest du unter „Postgres URL (internal)“. Die Datenbank ist bewusst kein Teil der Compose-Datei, damit sie Updates und Rollbacks der App übersteht.
2. **App anlegen:** Neue Ressource *Docker Compose Empty*, Inhalt von [`deploy/docker-compose.coolify.yml`](../deploy/docker-compose.coolify.yml) einfügen. Coolify liest diese Datei nicht aus dem Repository; nach einer Änderung den Inhalt erneut einfügen.
3. **Domain setzen:** Beim Service `app` die Domain eintragen, Port `8080`.
4. **Umgebungsvariablen setzen**, siehe [Konfiguration](#konfiguration).
5. **Deployen.** Beim Start laufen die Migrationen automatisch.
6. **Anmelden:** Unter `/anmelden` die Adresse aus `ADMIN_EMAIL` eingeben und dem Link in der Mail folgen. Danach einen Passkey einrichten (siehe [Anmeldung](anmeldung.md)).
7. **Erste Firma anlegen:** Im Admin-Bereich unter **Firmen** die Firma des Vermieters anlegen, dann unter **Benutzer** einen Firmen-Admin für sie (siehe [Firmen, Mietobjekte und Rollen](firmen-und-rollen.md)).

### Automatisch deployen

Damit jeder Push auf `main` nach erfolgreichem Build deployt wird, im GitHub-Repository setzen:

- Variable `AUTO_DEPLOY=true`
- Secrets `COOLIFY_WEBHOOK` (Deploy-Webhook der Ressource) und `COOLIFY_TOKEN` (API-Token aus Coolify)

## Konfiguration

Alle Werte kommen aus Umgebungsvariablen. Nichts davon gehört ins Repository.

| Variable | Pflicht | Bedeutung |
|---|---|---|
| `APP_IMAGE` | ja | `ghcr.io/roberteinsle/klarschiff` |
| `APP_TAG` | nein | Image-Tag, Standard `latest`; für Rollbacks ein `sha-…`-Tag |
| `APP_NAME` | ja | `Klarschiff` |
| `APP_KEY` | ja | Schlüssel für Verschlüsselung und Sessions, einmal erzeugen mit `php artisan key:generate --show` (oder `echo "base64:$(openssl rand -base64 32)"`). In Produktion nie ändern, sonst sind verschlüsselte Daten verloren |
| `APP_URL` | ja | Öffentliche Adresse mit `https://`, zum Beispiel `https://klarschiff.example.com`. Anmelde-Links werden nur mit diesem Host gebaut |
| `APP_LOCALE` | nein | Standard `de` |
| `ADMIN_EMAIL` | ja | Adresse des ersten Plattform-Admins. Beim ersten Anmeldelink für diese Adresse legt Klarschiff das Konto an |
| `PASSKEYS_USER_HANDLE_SECRET` | nein | Geheimnis für die Passkey-Benutzerkennung (z. B. `openssl rand -hex 32`). Ohne Wert wird `APP_KEY` verwendet |
| `DB_HOST` | ja | Interner Hostname der PostgreSQL-Ressource |
| `DB_PORT` | nein | Standard `5432` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | ja | Zugang zur Datenbank. Der Benutzer braucht nur Rechte auf diese eine Datenbank, keinen Superuser |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | ja* | SMTP-Zugang. *Nicht nötig, wenn im Admin-Bereich ein globaler Zugang hinterlegt ist, siehe [E-Mail-Versand](e-mail-versand.md) |
| `MAIL_FROM_ADDRESS` | ja* | Absenderadresse, zum Beispiel `klarschiff@example.com` |
| `MAIL_FROM_NAME` | nein | Absendername, Standard `Klarschiff` |
| `MAIL_MAILER` | nein | Standard `smtp` |
| `LANDING_SOURCE_URL` | nein | Link „Quellcode ansehen“, Standard ist dieses Repository |

`APP_DEBUG` ist in der Compose-Datei fest auf `false` gesetzt und bleibt es auch für interne Installationen. `SESSION_SECURE_COOKIE=true` ist ebenfalls fest gesetzt (Cookies nur über HTTPS).

Der Container ist nur über den Proxy von Coolify erreichbar und vertraut dessen `X-Forwarded-*`-Headern, damit Rate-Limits die echte Besucher-IP sehen. Port `8080` deshalb nie direkt ins Internet freigeben.

## Updates

Ein Update ist ein neues Image. Mit `AUTO_DEPLOY` passiert das von selbst; sonst in Coolify auf *Redeploy* klicken. Die Datenbank wird beim Start migriert. Vorher ein Backup machen.

## Rollback

In Coolify `APP_TAG` auf den `sha-…`-Tag einer früheren Version setzen (zu finden unter *Packages* im GitHub-Repository) und neu deployen. Danach `APP_TAG` wieder entfernen, sobald der Fehler behoben ist. Nicht auf Images mit ungepatchtem PHP zurückrollen.

## Backups

- **Datenbank:** In Coolify bei der PostgreSQL-Ressource geplante Backups einschalten, am besten auf einen S3-Speicher außerhalb des Servers.
- **Dateien:** Fotos und andere Uploads liegen im Volume `app-storage`. Dieses Volume mitsichern.
- Ein Backup gilt erst als Backup, wenn eine Wiederherstellung einmal ausprobiert wurde.

## Umzug auf einen anderen Server

Klarschiff hat keinen festen Bezug zu einem Server. Für einen Umzug: auf dem neuen Server wie oben installieren, dabei **denselben `APP_KEY`** verwenden, den Datenbank-Dump einspielen, das Volume `app-storage` übertragen und zuletzt den DNS-Eintrag der Domain umstellen.

## Impressum und Datenschutz

Nach der ersten Anmeldung unter **Admin → Rechtliches** die Angaben des Betreibers eintragen. Erst dann gibt es `/impressum` und `/datenschutz` und die Links im Fuß, siehe [Impressum und Datenschutz](rechtliches.md). Für eine öffentliche Installation in Deutschland ist beides Pflicht.

## Admin-Bereich absichern

Ist Klarschiff öffentlich erreichbar, empfiehlt sich zusätzlich Cloudflare Access vor dem Admin-Bereich (`/admin`). Klarschiff prüft Anmeldung und Rechte trotzdem vollständig selbst.
