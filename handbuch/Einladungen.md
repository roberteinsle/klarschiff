# Einladungen

Ein Konto als Vermieter gibt es standardmäßig nur auf Einladung. Interessierte füllen auf der Startseite ein kurzes Formular aus und bestätigen ihre E-Mail-Adresse, der Plattform-Admin entscheidet, und der Link zum Konto kommt per E-Mail. Reinigungskräfte brauchen keine Einladung: Ihr Vermieter legt sie unter **Benutzer** an.

## Ablauf

1. Auf der Startseite oder der Anmeldeseite **Einladung anfragen** wählen (`/einladung`): Vorname, Nachname, E-Mail-Adresse, Telefonnummer (freiwillig) und eine kurze Antwort auf die Frage „Woher kennen wir uns?“.
2. Die Person bekommt eine E-Mail und bestätigt darin ihre Adresse. Der Link gilt 7 Tage. Bis dahin erfährt niemand von der Anfrage, auch im Admin-Bereich steht sie nicht.
3. Nach der Bestätigung bekommen alle aktiven Plattform-Admins eine E-Mail mit dem Namen und einem Link in den Admin-Bereich. Die Person bekommt eine zweite E-Mail: Ihre Anfrage ist da, der Einladungslink folgt nach der Freigabe.
4. Unter **Admin → Einladungen** stehen alle Anfragen. Die Zahl im Menü zeigt, wie viele noch offen sind. Ein Tipp auf die Zeile zeigt alle Angaben.
5. **Einladung senden** schickt den Link an die angegebene Adresse. **Ablehnen** schickt nichts.
6. Die eingeladene Person öffnet den Link, trägt den Namen ihrer Vermietung ein und tippt auf **Konto anlegen**. Klarschiff legt eine eigene Firma an und macht die Person zu deren Firmen-Admin. Danach bietet Klarschiff einen Passkey an.
7. Als Firmen-Admin legt sie ihre Mietobjekte und Reinigungskräfte selbst an (siehe [Firmen, Mietobjekte und Rollen](Firmen-Mietobjekte-und-Rollen.md)).

Soll jemand zweiter Admin einer bestehenden Firma werden, legt der Plattform-Admin das Konto unter **Benutzer** an, nicht über eine Einladung.

## Im Admin-Bereich

| Status | Bedeutung | Was geht |
|---|---|---|
| Offen | wartet auf eine Entscheidung | einladen, ablehnen, löschen |
| Eingeladen | Link ist verschickt und gilt noch | erneut senden, zurückziehen, löschen |
| Abgelaufen | Link wurde in 7 Tagen nicht benutzt | erneut senden, zurückziehen, löschen |
| Angenommen | Konto ist angelegt | löschen (das Konto bleibt) |
| Abgelehnt | keine E-Mail verschickt | doch noch einladen, löschen |

Geht die E-Mail nicht raus, sagt Klarschiff das sofort. Dann den [E-Mail-Versand](E-Mail-Versand.md) prüfen und **Einladung erneut senden** wählen. Ein neuer Link macht den alten ungültig.

## Registrierung einstellen

**Admin → Einladungen → Registrierung einstellen** legt fest, wer ein Konto als Vermieter bekommt:

| Einstellung | Wirkung |
|---|---|
| Offen | Das Formular heißt „Konto anlegen“ und schickt den Link sofort an die angegebene Adresse, ohne Freigabe. Eine eigene Bestätigung entfällt, weil nur der Link zum Konto führt |
| Nur mit Einladung | Standard, Ablauf wie oben |
| Geschlossen | Kein Formular und kein Hinweis darauf. Konten legt nur der Plattform-Admin an. Schon verschickte Einladungen gelten weiter |

**Dein Vorname** macht aus der Frage „Woher kennen wir uns?“ die Frage „Woher kennst du …?“. Zusammen mit **Dein Nachname** steht er auch in der E-Mail nach der Bestätigung („… sobald Max Mustermann die Einladung bestätigt hat“). Ohne Namen heißt es dort „wir“. Der Name steht nur in der Datenbank dieser Installation.

Startseite, häufige Fragen, `llms.txt`, Sitemap, Datenschutzerklärung und Nutzungsbedingungen richten sich nach der Einstellung.

## Datenschutz und Sicherheit

- Abgelehnte, angenommene und abgelaufene Anfragen werden nach 30 Tagen gelöscht. Das erledigt Klarschiff einmal am Tag beim Aufruf irgendeiner Seite. Unbestätigte Anfragen löscht es, sobald ihr Link nach 7 Tagen abgelaufen ist. Offene Anfragen bleiben bis zur Entscheidung.
- Im Protokoll steht nur die Nummer der Anfrage, kein Name und keine Adresse.
- Wird ein Konto gelöscht, verschwindet auch die zugehörige Anfrage.
- Im Admin-Bereich steht bei jeder Anfrage, wann die Adresse bestätigt wurde. Bei Anfragen aus der Zeit vor dieser Funktion steht dort „nicht bestätigt“.
- Jeder Link enthält 32 zufällige Bytes, gespeichert wird nur der SHA-256-Hash. Er gilt 7 Tage und einmal. Öffnen allein löst nichts aus, erst der Knopf bestätigt die Adresse oder legt das Konto an. Fragt jemand vor der Bestätigung noch einmal an, zählt nur die neueste Anfrage. Wartet die Anfrage schon auf eine Entscheidung, kommt noch einmal die E-Mail über den Eingang.
- Die Antwort des Formulars ist immer gleich. Gibt es zu der Adresse schon ein aktives Konto, geht statt einer Anfrage ein normaler Anmeldelink dorthin.
- Rate-Limits: 10 Anfragen je IP in 10 Minuten, 5 je Adresse und 50 insgesamt in 24 Stunden. Ein verstecktes Feld hält einfache Bots ab.

## Technik

- `App\Services\Registration\InvitationService` (Ablauf), `RegistrationSettings` (Einstellung), `App\Http\Controllers\InvitationController`, `App\Filament\Resources\InvitationRequests`
- Fristen und Tageslimit: `config/klarschiff.php`, Abschnitt `invitations`
- Tests: `tests/Feature/InvitationTest.php`, `tests/Feature/Admin/InvitationAdminTest.php`
