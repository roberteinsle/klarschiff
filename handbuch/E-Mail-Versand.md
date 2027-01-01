# E-Mail-Versand

Klarschiff verschickt Anmeldelinks und später Benachrichtigungen per SMTP. Welcher Zugang verwendet wird, entscheidet Klarschiff in dieser Reihenfolge:

1. **SMTP-Zugang der Firma** des Empfängers, wenn einer hinterlegt und aktiv ist
2. **Globaler SMTP-Zugang** der Plattform, wenn hinterlegt und aktiv
3. **SMTP aus den Umgebungsvariablen** (`MAIL_HOST`, `MAIL_PORT` …, siehe [Konfiguration](Konfiguration.md))

## Zugang anlegen

Admin-Bereich → **E-Mail-Versand** → **Erstellen**.

| Feld | Bedeutung |
|---|---|
| Firma | Nur für Plattform-Admins. Leer = globaler Zugang für die ganze Plattform. Je Firma und global gibt es höchstens einen Zugang |
| Server, Port | z. B. `smtp.example.com`, `587` |
| Verschlüsselung | STARTTLS (meist Port 587), SSL/TLS (meist Port 465) oder keine. Bei STARTTLS und SSL/TLS verschickt Klarschiff nur verschlüsselt: Bietet der Server das nicht an, schlägt der Versand fehl |
| Benutzername, Passwort | Zugangsdaten. Das Passwort wird verschlüsselt gespeichert (`APP_KEY`) und beim Bearbeiten nicht angezeigt; leer lassen, um es zu behalten |
| Absender-Adresse, Absender-Name | z. B. `noreply@example.com`, „Ferienhof Muster“ |
| Aktiv | Inaktive Zugänge werden übersprungen |

Firmen-Admins sehen und pflegen nur den Zugang ihrer eigenen Firma, nie den globalen.

## Zugang testen

Beim Bearbeiten oben **Testmail senden**: Klarschiff schickt eine Testnachricht an die eigene Adresse, über genau diesen Zugang (auch wenn er noch inaktiv ist). Höchstens 5 Tests pro Minute. Schlägt der Versand fehl, steht der Grund im Log, nicht in der Oberfläche.

Ein fehlgeschlagener Versand eines Anmeldelinks wird ins Log geschrieben, ohne den Link selbst.

## Aussehen

Alle E-Mails sind aufgebaut wie die Anmeldeseite: oben ein marineblauer Balken mit Haken und App-Name, darunter der Text auf hellem Grund. Sie enthalten keine Bilder, weil viele Mailprogramme Bilder blockieren. Das Theme liegt in `resources/views/mail/klarschiff.css`, der Kopf in `resources/views/vendor/mail/html/header.blade.php`.
