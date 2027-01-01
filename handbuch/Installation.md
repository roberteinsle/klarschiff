# Installation

Diese Anleitung bringt Klarschiff auf einen eigenen Server: eine virtuelle Maschine bei **UpCloud**, darauf **Coolify** als Verwaltungsoberfläche, darin eine **PostgreSQL-Datenbank** und die App mit eigener Domain und HTTPS. Programmieren muss dafür niemand. Gebraucht werden ein UpCloud-Konto, eine Domain (bzw. Zugriff auf ihre DNS-Einträge), ein Postfach zum Versenden der Anmeldelinks und etwa eine Stunde Zeit.

Die Beispiele verwenden die Domain `example.com`. Klarschiff soll unter `klarschiff.example.com` laufen, Coolify unter `coolify.example.com`.

Klarschiff kommt als fertiges Docker-Image `ghcr.io/roberteinsle/klarschiff`. GitHub baut und prüft es bei jeder Änderung; der Server lädt es nur herunter und baut nie selbst.

**Server und Coolify:** Die [gemeinsame Anleitung für Server und Coolify](https://www.einsle.com/selbst-hosten) erklärt das Mieten und Absichern eines Servers, Coolify, die Domain und die Datensicherung ausführlicher, am Beispiel eines anderen Anbieters. Wer ihre Schritte 1 bis 5 erledigt hat, macht hier bei [5. Datenbank anlegen](#5-datenbank-anlegen) weiter. Die Abschnitte 1 bis 4 auf dieser Seite beschreiben denselben Weg mit UpCloud. Die Angaben zu Klarschiff selbst stehen nur hier.

## 1. UpCloud-Konto anlegen

UpCloud ist ein europäischer Cloud-Anbieter mit Rechenzentrum in Frankfurt; abgerechnet wird stundengenau.

**Konto über den Empfehlungslink anlegen:** <https://signup.upcloud.com/?promo=R5F4K3> (Empfehlungscode **`R5F4K3`**)

- **Du** bekommst bei der Anmeldung über den Link oder Code **25 € Startguthaben**.
- **Wir** bekommen für jedes neue Konto, das über den Code angelegt wird und mindestens zwei erfolgreiche Einmalzahlungen leistet, 28 Tage nach der ersten Zahlung **50 € Guthaben**. Damit wird der Betrieb und die Weiterentwicklung von Klarschiff unterstützt – danke!

Nach der Anmeldung im UpCloud-Hub die Zahlungsdaten hinterlegen und unter **Account → SSH keys** deinen öffentlichen SSH-Schlüssel eintragen. Wer noch keinen hat, erzeugt ihn auf dem eigenen Rechner mit `ssh-keygen -t ed25519` und kopiert den Inhalt von `~/.ssh/id_ed25519.pub`.

## 2. Server anlegen

Im UpCloud-Hub **Servers → Deploy server**:

| Einstellung | Wert |
|---|---|
| Standort | **DE-FRA1 (Frankfurt)** – die Daten bleiben in Deutschland |
| Plan | mindestens **2 CPU-Kerne und 4 GB RAM**. Das reicht für Coolify, die Datenbank und Klarschiff; gebaut wird auf dem Server nichts. |
| Speicher | 50 GB oder mehr (Fotos und Profilbilder liegen auf dem Server) |
| Betriebssystem | **Ubuntu Server 24.04 LTS** |
| Anmeldung | den SSH-Schlüssel aus Schritt 1, **kein** Passwort |
| Hostname | z. B. `klarschiff` |
| Backups | tägliche Sicherung des ganzen Servers einschalten (*Simple Backups*) |

Nach ein bis zwei Minuten läuft der Server. Seine **öffentliche IPv4- und IPv6-Adresse** steht in der Serverübersicht.

**Firewall:** Unter dem Server → **Firewall** nur eingehende Verbindungen auf den Ports **22** (SSH), **80** (HTTP) und **443** (HTTPS) erlauben, alles andere sperren. Die Oberfläche von Coolify (Port 8000) bleibt damit von außen zu; für die Ersteinrichtung reicht ein SSH-Tunnel (Schritt 4).

## 3. Domains auf den Server zeigen lassen

Beim Anbieter der Domain zwei Einträge anlegen:

| Name | Typ | Ziel |
|---|---|---|
| `klarschiff.example.com` | A (und AAAA) | IPv4 (und IPv6) des Servers |
| `coolify.example.com` | A (und AAAA) | IPv4 (und IPv6) des Servers |

Alternativ ein Platzhalter-Eintrag `*.example.com`, dann sind alle Unterdomains sofort erreichbar. Bis die Einträge überall bekannt sind, kann es einige Minuten dauern; prüfen lässt sich das mit `ping klarschiff.example.com`.

## 4. Coolify installieren

Coolify ist eine freie Oberfläche, mit der sich Apps und Datenbanken per Klick betreiben lassen; sie kümmert sich auch um die HTTPS-Zertifikate (Let's Encrypt).

```bash
ssh root@<IP-des-Servers>
curl -fsSL https://cdn.coollabs.io/coolify/install.sh | sudo bash
```

Die Installation dauert einige Minuten. Danach auf dem eigenen Rechner einen SSH-Tunnel öffnen:

```bash
ssh -L 8000:localhost:8000 root@<IP-des-Servers>
```

und im Browser `http://localhost:8000` aufrufen. **Sofort** das Admin-Konto anlegen – bis dahin könnte das jeder mit Zugang zum Server. Danach in Coolify:

- **Settings → General → Instance's Domain:** `https://coolify.example.com` eintragen und speichern. Ab dann ist Coolify ohne Tunnel über diese Adresse erreichbar, mit HTTPS. Diese Adresse braucht auch das automatische Deployment (Schritt 8).
- **Profil → Two-factor authentication** einschalten.
- **Settings → Notifications:** E-Mail einrichten, damit Coolify bei fehlgeschlagenen Deployments oder Backups Bescheid gibt.

## 5. Datenbank anlegen

**Projects → + Add** → Name z. B. `Klarschiff`. Im Projekt **+ New → Database → PostgreSQL**:

- **Image:** `postgres:18-alpine`
- Datenbankname und Benutzer z. B. `klarschiff`, das **Passwort von Coolify erzeugen lassen**
- **Keinen öffentlichen Port** freigeben – die App erreicht die Datenbank intern
- **Start** klicken

Unter der Datenbank steht die **interne Verbindung** (Postgres URL, *internal*). Daraus werden für die App gebraucht: der **Hostname** (eine lange Zeichenkette), Benutzer und Passwort.

Die Datenbank ist bewusst eine eigene Ressource und kein Teil der App. So übersteht sie Updates und Rollbacks der App unverändert.

**Backups der Datenbank** (dringend empfohlen): Bei der Datenbank → **Backups** einen täglichen Zeitplan anlegen, z. B. `0 3 * * *`. Sicherer als auf dem Server selbst liegen die Sicherungen in einem S3-Speicher, z. B. **UpCloud Managed Object Storage**: Bucket anlegen, in Coolify unter **Settings → S3 Storages** eintragen (Endpoint, Bucket, Access Key, Secret Key, mit **Validate** prüfen) und beim Backup als Ziel wählen. Aufbewahrung z. B. 30 Tage.

## 6. Klarschiff anlegen

Im selben Projekt **+ New → Docker Compose Empty**. In das Feld den Inhalt von [`deploy/docker-compose.coolify.yml`](https://github.com/roberteinsle/klarschiff/blob/main/deploy/docker-compose.coolify.yml) einfügen und speichern. Coolify liest diese Datei nicht selbst aus dem Repository: Ändert sie sich in einer neuen Version, den Inhalt erneut einfügen (steht dann in den Release-Hinweisen).

Beim Service **app**:

| Feld | Wert |
|---|---|
| Domains | `https://klarschiff.example.com:8080` – der Zusatz `:8080` sagt Coolify, auf welchem Port die App im Container lauscht; nach außen läuft alles über HTTPS auf Port 443 |

**Noch nicht deployen** – erst die Umgebungsvariablen eintragen (**Environment Variables**, am bequemsten über **Developer view**):

```env
APP_IMAGE=ghcr.io/roberteinsle/klarschiff
APP_TAG=latest
APP_NAME=Klarschiff
APP_KEY=base64:...
APP_URL=https://klarschiff.example.com
ADMIN_EMAIL=admin@example.com

DB_HOST=<interner Hostname aus Schritt 5>
DB_PORT=5432
DB_DATABASE=klarschiff
DB_USERNAME=klarschiff
DB_PASSWORD=<Passwort aus Schritt 5>

MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_REQUIRE_TLS=true
MAIL_USERNAME=klarschiff@example.com
MAIL_PASSWORD=<Passwort des Postfachs>
MAIL_FROM_ADDRESS=klarschiff@example.com
MAIL_FROM_NAME=Klarschiff
```

- **`APP_KEY`** verschlüsselt Sitzungen und gespeicherte Zugangsdaten (z. B. SMTP-Passwörter). Einmal erzeugen und **nie wieder ändern**: `echo "base64:$(openssl rand -base64 32)"`. Zusätzlich an einem sicheren Ort außerhalb des Servers aufbewahren (Passwort-Manager).
- **`APP_TAG`:** `latest` ist immer der neueste geprüfte Stand von `main`. Wer lieber einen festen Stand fährt, trägt einen `sha-…`-Tag ein (siehe Schritt 9).
- **`ADMIN_EMAIL`:** die Adresse des ersten Plattform-Admins. Beim ersten Anmeldelink für diese Adresse legt Klarschiff das Konto an.
- **E-Mail:** Ohne funktionierenden Mailversand kann sich niemand anmelden – die Anmeldelinks kommen per Mail. Ein normales Postfach beim Domain-Anbieter reicht. Den Zugang kann man auch später im Admin-Bereich unter **E-Mail-Versand** hinterlegen, dann dürfen die `MAIL_*`-Variablen leer bleiben (siehe [E-Mail-Versand](E-Mail-Versand.md)).
- Alle Variablen mit Bedeutung: [Konfiguration](Konfiguration.md).

**Image öffentlich?** Das Image liegt in der GitHub Container Registry. Ist das Paket privat, unter **Sources/Registries** in Coolify Zugangsdaten für `ghcr.io` hinterlegen (GitHub-Benutzer und ein Token mit `read:packages`); ist es öffentlich, ist nichts zu tun.

Jetzt **Deploy** klicken. Coolify lädt das Image, die App legt beim ersten Start alle Tabellen an und Coolify holt das HTTPS-Zertifikat. Wenn der Status auf *Running (healthy)* steht, ist Klarschiff unter `https://klarschiff.example.com` erreichbar.

## 7. Erste Schritte in Klarschiff

1. `https://klarschiff.example.com/anmelden` öffnen, die Adresse aus `ADMIN_EMAIL` eingeben und den Link aus der Mail öffnen.
2. Den angebotenen **Passkey** einrichten (siehe [Anmeldung](Anmeldung.md)).
3. **Admin → Rechtliches:** Angaben des Betreibers eintragen. Erst dann gibt es Impressum und Datenschutzerklärung, beides ist für eine öffentliche Seite Pflicht (siehe [Impressum und Datenschutz](Impressum-und-Datenschutz.md)).
4. **Admin → E-Mail-Versand:** globalen SMTP-Zugang prüfen oder hinterlegen.
5. **Admin → Einladungen → Registrierung einstellen:** festlegen, wer ein Konto als Vermieter bekommt: jeder, nur wer eingeladen ist (Standard) oder niemand ohne dich (siehe [Einladungen](Einladungen.md)). Betreibst du Klarschiff nur für dich, wähle „Geschlossen“.
6. **Admin → Firmen:** die Firma des ersten Vermieters anlegen, dann unter **Benutzer** einen Firmen-Admin für sie. Der Firmen-Admin legt danach selbst seine Mietobjekte und Reinigungskräfte an (siehe [Firmen, Mietobjekte und Rollen](Firmen-Mietobjekte-und-Rollen.md)).

## 8. Automatisch deployen (Autodeploy)

Mit Autodeploy spielt jede geprüfte Änderung auf `main` automatisch ein: GitHub testet, baut das Image und ruft danach den Deploy-Webhook von Coolify auf.

**In Coolify:**

1. **Keys & Tokens → API tokens → Create:** Name z. B. `github-deploy`, Berechtigung **deploy**. Den Token sofort kopieren, er wird nur einmal angezeigt.
2. Bei der Klarschiff-Ressource → **Webhooks**: die **Deploy Webhook**-Adresse kopieren (sie beginnt mit `https://coolify.example.com/api/v1/deploy?uuid=…`).

**In GitHub** (im Repository bzw. im eigenen Fork → **Settings → Secrets and variables → Actions**):

| Art | Name | Wert |
|---|---|---|
| Secret | `COOLIFY_WEBHOOK` | die Webhook-Adresse aus Coolify |
| Secret | `COOLIFY_TOKEN` | der API-Token aus Coolify |
| Variable | `AUTO_DEPLOY` | `true` |

Ab dann läuft nach jedem Push auf `main` der Workflow **Build**: Tests → Image → Deploy. Unter **Actions** sieht man jeden Lauf; schlägt ein Test fehl, wird nichts deployt. Coolify muss dafür aus dem Internet erreichbar sein (Schritt 4). Läuft Coolify nur in einem privaten Netz (z. B. Tailscale), `AUTO_DEPLOY` weglassen und in Coolify von Hand **Redeploy** klicken.

Zusätzlich baut GitHub das Image einmal pro Woche neu, damit Sicherheitskorrekturen von PHP und Alpine ankommen, auch ohne Änderung am Code. Mit Autodeploy wird auch dieser Stand eingespielt.

## 9. Updates und Rollback

**Mit Autodeploy** kommt jede Änderung von selbst. **Ohne Autodeploy:** in Coolify bei der App **Redeploy** klicken; mit `APP_TAG=latest` und `pull_policy: always` holt Coolify dabei das neueste Image.

1. Vorher in Coolify bei der Datenbank **Backups → Backup Now**.
2. Datenbank-Änderungen laufen beim Start automatisch.

**Zurück auf einen früheren Stand:** Jedes Image hat zusätzlich einen Tag `sha-…` (die ersten Zeichen des Commits, zu finden im GitHub-Repository unter **Packages** oder im Lauf unter **Actions**). In Coolify `APP_TAG` auf diesen Tag setzen, **Save**, **Redeploy**. Sobald der Fehler behoben ist, `APP_TAG` wieder auf `latest`. Die Datenbank wird dabei nicht zurückgedreht; macht eine Änderung an der Datenbank Probleme, das Backup aus Punkt 1 einspielen (Schritt 11).

## 10. Sicherungen im Blick behalten

| Was | Wo | Wie oft |
|---|---|---|
| Datenbank | Coolify → S3-Speicher | täglich |
| ganzer Server (inkl. Fotos und Profilbilder im Volume `app-storage`) | UpCloud *Simple Backups* | täglich |
| Coolify-Einstellungen | Coolify → **Settings → Backup** → S3-Speicher | täglich |
| `APP_KEY` | Passwort-Manager, außerhalb des Servers | einmal |

Einmal im Quartal ausprobieren, ob sich ein Datenbank-Backup wirklich einspielen lässt. Ein Backup gilt erst als Backup, wenn eine Wiederherstellung einmal geklappt hat.

## 11. Aus dem Backup wiederherstellen

Zur Wiederherstellung gehören drei Teile: das **Datenbank-Backup**, das **Volume `app-storage`** (Profilbilder und Fotos) und derselbe **`APP_KEY`**. Ohne denselben Schlüssel lassen sich verschlüsselte Daten (z. B. SMTP-Passwörter) nicht mehr lesen.

**Wichtig vorab:** Beim Einspielen wird die Datenbank vollständig durch den Stand des Backups ersetzt. Alles, was seit dem Backup eingetragen wurde, ist danach weg.

| Lage | Vorgehen |
|---|---|
| Daten versehentlich gelöscht oder kaputt | Datenbank wie unten einspielen |
| Eine Änderung macht Probleme | Datenbank wie unten einspielen und `APP_TAG` auf den vorigen `sha-…`-Tag setzen (Schritt 9) |
| ganzer Server weg oder Coolify startet nicht mehr | im UpCloud-Hub beim Server → **Backups** die letzte Sicherung des ganzen Servers wiederherstellen; danach prüfen, ob die App läuft, und notfalls die Datenbank wie unten einspielen |

**Datenbank einspielen** (Beispiel: Datenbank und Benutzer heißen `klarschiff` wie in Schritt 5):

1. **App anhalten:** In Coolify bei der App **Stop**.
2. **Backup-Datei holen:** In Coolify bei der Datenbank → **Backups** (bzw. im S3-Speicher) die gewünschte Sicherung herunterladen. Coolify sichert im Custom-Format von PostgreSQL, die Datei endet meist auf `.dmp`; eine Datei auf `.gz` vorher mit `gunzip` entpacken.
3. **Datei auf den Server kopieren** (auf dem eigenen Rechner):
   ```bash
   scp klarschiff-backup.dmp root@<IP-des-Servers>:/root/
   ```
4. **Datenbank-Container finden** (per SSH auf dem Server). Sein Name ist der interne Hostname aus Schritt 5:
   ```bash
   docker ps --format '{{.Names}}  {{.Image}}' | grep postgres
   ```
5. **Datenbank leeren und neu anlegen:**
   ```bash
   docker exec -i <Container> psql -U klarschiff -d postgres -c 'DROP DATABASE klarschiff WITH (FORCE);' -c 'CREATE DATABASE klarschiff OWNER klarschiff;'
   ```
6. **Backup einspielen:**
   ```bash
   docker cp /root/klarschiff-backup.dmp <Container>:/tmp/klarschiff-backup.dmp
   docker exec -i <Container> pg_restore -U klarschiff -d klarschiff --no-owner --exit-on-error /tmp/klarschiff-backup.dmp
   docker exec -i <Container> rm /tmp/klarschiff-backup.dmp
   ```
   Ohne Ausgabe ist alles gut. Bei einer Fehlermeldung nicht weitermachen, sondern die Meldung notieren und Hilfe holen.
7. **App starten:** **Deploy** klicken und warten, bis der Status *Running (healthy)* zeigt. Dann anmelden und stichprobenartig die zuletzt eingetragenen Daten prüfen.

## 12. Umzug auf einen anderen Server

Klarschiff hat keinen festen Bezug zu einem Server. Für einen Umzug, etwa auf den eigenen Server eines Vermieters:

1. Auf dem neuen Server die Schritte 1 bis 6 durchgehen, mit **demselben `APP_KEY`**, aber noch nicht deployen.
2. Auf dem alten Server die App anhalten und ein frisches Datenbank-Backup ziehen.
3. Das Backup auf dem neuen Server einspielen (Schritt 11, Punkte 3 bis 6).
4. Das Volume `app-storage` übertragen, z. B. per `docker run --rm -v <Volume>:/data -v /root:/backup alpine tar czf /backup/storage.tgz -C /data .` auf dem alten und umgekehrt mit `tar xzf` auf dem neuen Server.
5. Auf dem neuen Server **Deploy**, dann den DNS-Eintrag der Domain auf die neue IP umstellen.
6. Passkeys hängen an der Domain aus `APP_URL`: Bleibt die Domain gleich, funktionieren sie weiter. Bei einer neuen Domain richtet jeder seinen Passkey einmal neu ein.

## 13. Admin-Bereich zusätzlich schützen (empfohlen)

Läuft Klarschiff hinter **Cloudflare**, kann der Admin-Bereich zusätzlich hinter **Cloudflare Zero Trust (Access)** liegen: eine Access-Anwendung (Self-hosted) nur für den Pfad `/admin` der eigenen Domain, mit einer Policy für alle, die den Admin-Bereich brauchen (Plattform- und Firmen-Admins). Klarschiff prüft Anmeldung und Rechte trotzdem vollständig selbst; Access ist eine zusätzliche Schicht. Damit sie sich nicht über die Server-IP umgehen lässt, nimmt der Server Web-Verkehr dann nur über Cloudflare an (Firewall nur für Cloudflare-IPs oder Cloudflare Tunnel). Startseite, Anmeldung und die Seiten der Reinigungskräfte bleiben außerhalb von Access.
