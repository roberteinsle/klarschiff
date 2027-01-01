# Konfiguration

Alle Werte kommen aus Umgebungsvariablen, in Coolify unter **Environment Variables** der App (siehe [Installation](Installation.md#6-klarschiff-anlegen)). Nichts davon gehört ins Repository.

| Variable | Pflicht | Bedeutung |
|---|---|---|
| `APP_IMAGE` | ja | `ghcr.io/roberteinsle/klarschiff` |
| `APP_TAG` | nein | Image-Tag, Standard `latest`; für Rollbacks ein `sha-…`-Tag |
| `APP_NAME` | ja | `Klarschiff` |
| `APP_KEY` | ja | Schlüssel für Verschlüsselung und Sessions, einmal erzeugen mit `php artisan key:generate --show` (oder `echo "base64:$(openssl rand -base64 32)"`). In Produktion nie ändern, sonst sind verschlüsselte Daten verloren |
| `APP_URL` | ja | Öffentliche Adresse mit `https://`, zum Beispiel `https://klarschiff.example.com`. Anmelde-Links, `sitemap.xml`, `robots.txt` und `llms.txt` werden nur mit diesem Host gebaut |
| `APP_LOCALE` | nein | Standard `de` |
| `ADMIN_EMAIL` | ja | Adresse des ersten Plattform-Admins. Beim ersten Anmeldelink für diese Adresse legt Klarschiff das Konto an |
| `PASSKEYS_USER_HANDLE_SECRET` | nein | Geheimnis für die Passkey-Benutzerkennung (z. B. `openssl rand -hex 32`). Ohne Wert wird `APP_KEY` verwendet |
| `DB_HOST` | ja | Interner Hostname der PostgreSQL-Ressource |
| `DB_PORT` | nein | Standard `5432` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | ja | Zugang zur Datenbank. Der Benutzer braucht nur Rechte auf diese eine Datenbank, keinen Superuser |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | ja* | SMTP-Zugang. *Nicht nötig, wenn im Admin-Bereich ein globaler Zugang hinterlegt ist, siehe [E-Mail-Versand](E-Mail-Versand.md) |
| `MAIL_REQUIRE_TLS` | nein | `true` (empfohlen): Mails gehen nur über eine verschlüsselte Verbindung (STARTTLS oder SSL/TLS) zum Mailserver, sonst schlägt der Versand fehl. Standard `false`: verschlüsselt nur, wenn der Server es anbietet. Gilt nur für den Zugang aus den Umgebungsvariablen |
| `MAIL_FROM_ADDRESS` | ja* | Absenderadresse, zum Beispiel `klarschiff@example.com` |
| `MAIL_FROM_NAME` | nein | Absendername, Standard `Klarschiff` |
| `MAIL_MAILER` | nein | Standard `smtp` |
| `LANDING_SOURCE_URL` | nein | Link „Code auf GitHub“ auf der Startseite, Standard ist dieses Repository |
| `LANDING_SERVER_GUIDE_URL` | nein | Link „Server einrichten“ auf der Startseite, Standard ist die [gemeinsame Anleitung für Server und Coolify](https://www.einsle.com/selbst-hosten) |
| `LANDING_INSTALL_URL` | nein | Link „Klarschiff installieren“ auf der Startseite, Standard ist die Seite [Installation](Installation.md) |

`APP_DEBUG` ist in der Compose-Datei fest auf `false` gesetzt und bleibt es auch für interne Installationen. `SESSION_SECURE_COOKIE=true` ist ebenfalls fest gesetzt (Cookies nur über HTTPS).

Der Container ist nur über den Proxy von Coolify erreichbar und vertraut dessen `X-Forwarded-*`-Headern, damit Rate-Limits die echte Besucher-IP sehen. Port `8080` deshalb nie direkt ins Internet freigeben.

Wer ein Konto als Vermieter bekommt (offen, nur mit Einladung, geschlossen), ist keine Umgebungsvariable, sondern eine Einstellung im Admin-Bereich: siehe [Einladungen](Einladungen.md).

## Lokal

Für die Entwicklung steht eine Vorlage in `.env.example`; Mails landen dort im Log. Siehe [Entwicklung](Entwicklung.md).
