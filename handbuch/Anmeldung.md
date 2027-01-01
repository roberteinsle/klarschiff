# Anmeldung

Klarschiff kennt keine Passwörter. Man meldet sich mit einem **Passkey** an (Fingerabdruck, Gesichtserkennung oder Geräte-PIN) oder mit einem **einmaligen Link per E-Mail**.

## So meldest du dich an

1. `/anmelden` öffnen.
2. **Mit Passkey anmelden** tippen, wenn auf dem Gerät schon ein Passkey eingerichtet ist.
3. Sonst unten die E-Mail-Adresse eingeben und **Link per E-Mail senden** tippen. Die Seite sagt immer dasselbe, egal ob die Adresse bekannt ist: „Falls die Adresse bei uns bekannt ist, haben wir dir einen Anmeldelink geschickt.“
4. Den Link in der Mail öffnen und **Jetzt anmelden** tippen.
5. Nach der ersten Anmeldung per Link bietet Klarschiff an, einen Passkey einzurichten. Das geht auch später unter **Passkeys** (im Admin-Bereich im Benutzermenü oben rechts, für Reinigungskräfte unten auf der Startseite).

Nach der Anmeldung landen Plattform- und Firmen-Admins im Admin-Bereich (`/admin`), Reinigungskräfte auf ihrer Startseite (`/app`).

## Passkeys verwalten

Unter `/konto/passkeys` stehen alle eingerichteten Passkeys mit Datum der Einrichtung und der letzten Nutzung. Jedes Gerät bekommt einen eigenen Namen, zum Beispiel „Mein Handy“. Ein verlorenes Gerät hier mit **Entfernen** sperren. Die App fragt vorher nach; der Anmeldelink per E-Mail geht weiterhin.

Passkeys sind an die Domain aus `APP_URL` gebunden. Zieht Klarschiff auf eine andere Domain um, müssen alle Benutzer ihre Passkeys neu einrichten (Anmeldung per Link funktioniert weiter).

## Wer sich anmelden kann

- Nur aktive Benutzer einer aktiven Firma. Ein deaktivierter Benutzer oder eine deaktivierte Firma sperrt die Anmeldung per Link **und** per Passkey. Wer beim Deaktivieren noch angemeldet ist, wird beim nächsten Aufruf abgemeldet.
- Ein Anmeldelink oder Passkey legt nie ein neues Konto an. Vermieter bekommen ihr Konto über eine [Einladung](Einladungen.md) oder vom Plattform-Admin, Reinigungskräfte von ihrem Vermieter.
- Einzige Ausnahme: Der erste Plattform-Admin entsteht aus `ADMIN_EMAIL`: Beim ersten Anmeldelink für diese Adresse legt Klarschiff das Konto an.

## Sicherheit des Anmeldelinks

- Der Link enthält 32 zufällige Bytes (64 Hex-Zeichen). In der Datenbank liegt nur der SHA-256-Hash.
- Gültig 15 Minuten und nur einmal. Das Einlösen ist atomar, ein Doppelklick meldet nicht zweimal an.
- Ein neuer Link macht ältere offene Links desselben Kontos ungültig; nach der Anmeldung werden alle übrigen gelöscht.
- Das Format wird schon in der Route geprüft, alles andere ist sofort „nicht gefunden“.
- Der Link in der Mail zeigt nur einen Bestätigungsknopf; erst der Knopf meldet an. So lösen Mail-Scanner, die Links vorab öffnen, nichts aus.
- Suche und Versand laufen nach der Antwort an den Browser (gleiche Antwort und Antwortzeit für bekannte und unbekannte Adressen).
- Der Link wird nur mit dem Host aus `APP_URL` gebaut, nie aus der Anfrage.
- `Referrer-Policy: no-referrer`, damit der Link nicht über den Referer abfließt. Token und Link landen nie im Log.
- Rate-Limits: Anfordern 3-mal je Adresse und 10-mal je IP in 10 Minuten, dazu höchstens 20-mal je Adresse in 24 Stunden (die Anmeldung per Passkey geht dann weiter), Einlösen 10-mal je Minute und IP, Passkey-Anmeldung 6-mal je Minute.
- Weiterleitungen nach der Anmeldung (`?next=`) nur auf interne Pfade.

Die Tests dazu stehen in `tests/Feature/Auth/`.
