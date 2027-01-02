# Checklisten

Jedes Mietobjekt hat eine eigene **Checkliste**: die Arbeitsschritte einer Reinigung in der Reihenfolge, in der sie erledigt werden. Die Reinigungskraft hakt sie in ihrer Schicht am Handy ab und meldet am Ende „Wohnung ist bereit“.

## Checkliste anlegen (Vermieter)

Admin-Bereich → **Mietobjekte** → Mietobjekt bearbeiten → Bereich **Checkliste** unter dem Formular.

Das Formular ist in **Aufgabe**, **Foto und Mangel** und **Weitere Einstellungen** gegliedert. Die weiteren Einstellungen (Intervall, Reihenfolge, Erinnerung) sind eingeklappt, weil die meisten Punkte sie nicht brauchen; ist dort etwas gesetzt, sind sie beim Bearbeiten offen.

Jeder Punkt hat:

| Feld | Bedeutung |
|---|---|
| Abschnitt | Optionale Überschrift, z. B. Küche, Bad, Schlafzimmer. Punkte mit gleichem Abschnitt stehen auf dem Handy zusammen. |
| Punkt | Was zu tun ist, bis 500 Zeichen. |
| Hinweis | Optional, bis 2000 Zeichen, z. B. „Soll: 5 Gabeln“ oder „gemäß Foto einräumen“. Steht klein unter dem Punkt. |
| Referenzfoto | Optional. Zeigt, wie es nachher aussehen soll (JPEG, PNG oder WebP, bis 8 MB). Die Reinigungskraft sieht es als Kachel und kann es vergrößern. |
| Foto nötig | Der Punkt lässt sich nur mit einem Foto vom Ergebnis abhaken, z. B. vom fertigen Bad. Das Foto steht mit Uhrzeit an der Schicht (Protokoll). |
| Sollzeit | Optional, 1 bis 600 Minuten: Richtwert, wie lange der Punkt dauern soll. Die Tabelle zeigt die Summe für die ganze Liste. |
| Erinnerung nach | Optional, 1 bis 600 Minuten, mit kurzem Erinnerungstext (bis 120 Zeichen). Siehe [Erinnerungen](#erinnerungen). |
| Nur jede n-te Reinigung | Optional, 2 bis 100. Leer heißt: bei jeder Reinigung. Mit 5 erscheint der Punkt nur bei jeder 5. Reinigung des Mietobjekts (5., 10., 15. …), siehe [Intervall-Aufgaben](#intervall-aufgaben). |
| Zuerst erledigen | Alle Punkte danach bleiben gesperrt, bis dieser Punkt erledigt ist, siehe [Reihenfolge erzwingen](#reihenfolge-erzwingen). |
| Mangel melden möglich | Die Reinigungskraft kann an diesem Punkt direkt einen Mangel melden, mit Text und optional Foto, siehe [Mängel an einem Punkt](#mängel-an-einem-punkt). |

- **Reihenfolge:** Die Pfeile **Nach oben** und **Nach unten** in jeder Zeile verschieben einen Punkt um einen Platz. Für größere Umbauten das Symbol über der Tabelle antippen und die Punkte mit der Maus an ihren Platz ziehen. Neue Punkte stehen am Ende.
- **Mit Claude bearbeiten:** Über den [MCP-Server](MCP.md) kann ein KI-Assistent wie Claude Punkte hinzufügen, ändern, verschieben, löschen oder die ganze Liste ersetzen.
- **Von Mietobjekt übernehmen:** kopiert die Checkliste eines anderen Mietobjekts derselben Firma samt Fotos. So reicht eine gemeinsame Grundliste, die je Wohnung ergänzt wird. Mit „Bisherige Punkte ersetzen“ wird die vorhandene Liste vorher gelöscht.
- **Änderungen** an der Checkliste gelten für alle Schichten, in denen noch nichts abgehakt ist, auch für schon geöffnete. Sobald die Reinigungskraft den ersten Punkt abhakt, behält die Schicht ihre Punkte.

## Intervall-Aufgaben

Manche Arbeiten sind nicht bei jeder Reinigung nötig, etwa Fußleisten abstauben, Kühlschrank abtauen oder Fenster außen putzen. Dafür bekommt der Punkt im Feld **Nur jede n-te Reinigung** eine Zahl.

- **Gezählt** werden die fertig gemeldeten Reinigungen des Mietobjekts („Wohnung ist bereit“). Die nächste Reinigung ist die Anzahl plus eins. Bei 5 erscheint der Punkt in der 5., 10., 15. Reinigung usw.
- **Abgesagte oder nicht fertig gemeldete Schichten zählen nicht.** Fällt eine Reinigung aus, verschiebt sich der Punkt also nur, er geht nicht verloren.
- **Wer gerade reinigt, ist egal:** Die Zählung gilt für das Mietobjekt, nicht für die Reinigungskraft.
- Die Reinigungskraft sieht Intervall-Punkte nur in der Schicht, in der sie dran sind, mit dem Zusatz „nur jede 5. Reinigung“. In allen anderen Schichten stehen sie nicht in der Liste und zählen nicht bei „12 von 40 erledigt“ mit.
- Die Zahl wird beim Öffnen der Checkliste bestimmt und bis zum ersten Häkchen bei jedem Öffnen neu geprüft. Wird in der Zwischenzeit eine andere Reinigung desselben Mietobjekts fertig gemeldet, passt sich die Liste noch an.
- In der Tabelle der Checkliste zeigt die Spalte **Intervall** „jede 5.“ oder „immer“.

## Erinnerungen

Manche Arbeit läuft nebenher, z. B. die Waschmaschine. Bekommt der Punkt „Waschmaschine gestartet“ eine **Erinnerung nach** 90 Minuten mit dem Text „Wäsche in den Trockner legen“, passiert Folgendes:

- Hakt die Reinigungskraft den Punkt ab, erscheint oben in der Checkliste „⏰ Wäsche in den Trockner legen · um 11:45 Uhr“.
- Zur Uhrzeit wird der Hinweis rot („jetzt fällig“), das Handy vibriert und zeigt eine Mitteilung, sofern die Reinigungskraft Mitteilungen im Browser erlaubt hat (die Frage kommt beim ersten Abhaken).
- Das klappt, solange die Checkliste im Browser offen ist. Wer sie später wieder öffnet, sieht den Hinweis weiter oben in der Liste. Push-Nachrichten auf ein gesperrtes Handy folgen mit dem Modul Benachrichtigungen.
- Häkchen zurücknehmen entfernt die Erinnerung.
## Reihenfolge erzwingen

Manche Arbeiten müssen zuerst laufen, weil sie Zeit brauchen: Waschmaschine starten, Fenster zum Lüften öffnen, Akkulampen ans Ladegerät. Solche Punkte bekommen **Zuerst erledigen**.

- Alle Punkte **danach** (in der Reihenfolge der Liste) sind auf dem Handy grau mit Schloss und dem Hinweis „Gesperrt: erst „Waschmaschine starten“ erledigen.“ Sie lassen sich weder abhaken noch fotografieren.
- Der Punkt selbst trägt den Hinweis „Zuerst erledigen, dann geht es weiter“. Sobald er abgehakt ist (bei „Foto nötig“ mit Foto), sind die folgenden Punkte frei, bis zum nächsten „Zuerst erledigen“-Punkt.
- Mehrere solche Punkte sind möglich, z. B. einer am Anfang und einer vor dem Abschluss. Punkte davor sind nie gesperrt.
- Die Sperre wird auch auf dem Server geprüft, nicht nur auf dem Handy.

## Mängel an einem Punkt

Bei Punkten wie „Ladekabel vorhanden und unbeschädigt“ ist oft gleich klar, dass etwas fehlt oder kaputt ist. Ist **Mangel melden möglich** gesetzt, steht unter dem Punkt der Link **Mangel melden**.

- Die Reinigungskraft schreibt, was kaputt ist oder fehlt (Pflicht, bis 2000 Zeichen) und kann ein Foto anhängen.
- Der Punkt gilt damit als erledigt und blockiert „Wohnung ist bereit“ nicht. Auf dem Handy steht er mit rotem Ausrufezeichen und „Mangel gemeldet“.
- Mit **Mangel ändern** lässt sich der Text oder das Foto ersetzen, mit **Mangel zurücknehmen** ist der Punkt wieder offen. Vorher fragt die App nach, weil Text und Foto dabei gelöscht werden.
- Der Vermieter sieht Mängel in der Schichten-Liste („Bereit · 1 Mangel“, rot), an der Schicht in der Spalte **Mangel** (mit Link zum Foto) und im **Protokoll**.
- Für alles, was zu keinem Punkt passt, bleibt das Feld **Mängel und Hinweise** unten.

## Checkliste importieren

Statt jeden Punkt einzeln anzulegen, lässt sich eine Liste aus einer Datei einlesen: **Checkliste** → **Importieren**.

**Textdatei (.txt):** ein Punkt je Zeile, UTF-8.

```text
# Start
Waschmaschine starten | zuerst

# Küche
Arbeitsflächen und Spüle reinigen
Besteck zählen | Soll: je 4 Messer, Gabeln, Löffel | 5 min
Besteckschublade einräumen | wie auf dem Foto | foto: besteck.jpg
Kühlschrank abtauen | jede 10. Reinigung | 20 min
Waschmaschine starten | erinnerung 90 min: Wäsche in den Trockner legen
Wasserkocher vorhanden und unbeschädigt | mangel

# Bad
Bad nach der Reinigung fotografieren | foto nötig
// Zeilen mit // sind Kommentare
```

- `# Name` beginnt einen Abschnitt.
- Nach `|` folgen Zusätze: `foto: datei.jpg` hängt ein Referenzfoto an, `foto nötig` verlangt ein Foto beim Abhaken, `15 min` setzt die Sollzeit, `alle 5` oder `jede 5. Reinigung` macht den Punkt zur Intervall-Aufgabe, `erinnerung 90 min: Text` setzt eine Erinnerung, alles andere wird zum Hinweis.
- Nach `|` folgen Zusätze: `foto: datei.jpg` hängt ein Referenzfoto an, `foto nötig` verlangt ein Foto beim Abhaken, `15 min` setzt die Sollzeit, `alle 5` oder `jede 5. Reinigung` macht den Punkt zur Intervall-Aufgabe, `zuerst` sperrt die folgenden Punkte bis zu diesem, `mangel` (oder `mängel möglich`, `fehlmenge`) erlaubt eine Mängelmeldung, alles andere wird zum Hinweis.
- Leere Zeilen werden übersprungen, ein `-` am Zeilenanfang ist erlaubt.

**ZIP-Datei (.zip):** genau eine Textdatei wie oben plus die Fotos (JPEG, PNG, WebP). Der Dateiname im Punkt muss zum Foto passen, Groß- und Kleinschreibung egal, Ordner im ZIP spielen keine Rolle.

Grenzen: höchstens 300 Punkte, 120 Dateien, 50 MB entpackt und 8 MB je Foto. Fotos werden beim Import geprüft; was kein Bild ist, bricht den Import ab, ohne etwas zu speichern. Mit „Bisherige Punkte ersetzen“ wird die alte Liste ersetzt, sonst werden die neuen Punkte angehängt.

Eine erfundene Beispiel-Liste liegt in `database/seeders/data/beispiel-checkliste.txt`; der Demo-Seeder legt sie für die erste Wohnung an.

## Abhaken (Reinigungskraft)

Auf der Startseite hat jede eigene Schicht den Knopf **Checkliste öffnen**. Klarschiff übernimmt dabei die aktuelle Checkliste des Mietobjekts in die Schicht; bis zum ersten Häkchen wird sie bei jedem Öffnen aktualisiert.

- **Tippen auf eine Zeile** hakt den Punkt ab oder nimmt das Häkchen zurück. Oben zeigt ein Balken „12 von 40 erledigt“. Das Häkchen erscheint sofort und wird im Hintergrund gespeichert. Klappt das nicht, etwa ohne Netz, geht es zurück und unter dem Punkt steht „Nicht gespeichert. Prüf deine Verbindung und tippe noch einmal.“
- **Intervall-Aufgaben** erscheinen nur in der Reinigung, in der sie dran sind, mit dem Zusatz „nur jede 5. Reinigung“.
- **Sollzeiten** stehen klein unter dem Punkt („ca. 5 Min.“), die Summe oben neben der Uhrzeit („Richtwert 2 Std.“). Die tatsächliche Dauer erfasst Klarschiff noch nicht.
- **Punkte mit Foto:** Tippen öffnet die Kamera. Abhaken ohne Foto geht nicht. Während das Foto unterwegs ist, steht dort „Foto wird gesendet ...“ und darunter der Stand in Prozent; kommt es nicht an, sagt die Zeile das und das Foto lässt sich noch einmal aufnehmen. Nach dem Foto ist der Punkt erledigt, das Bild erscheint als Kachel. Ein neues Foto ersetzt das alte.
- **Referenzfotos** stehen als Kachel unter dem Punkt; Tippen zeigt sie groß.
- **Gesperrte Punkte** (grau, mit Schloss) werden frei, sobald der „Zuerst erledigen“-Punkt davor abgehakt ist.
- **Mangel melden:** bei manchen Punkten direkt unter dem Punkt, siehe [Mängel an einem Punkt](#mängel-an-einem-punkt).
- **Mängel und Hinweise:** Freitextfeld unten, z. B. „Toaster defekt, nur 4 Gabeln da“. Der Vermieter sieht es an der Schicht. **Speichern** sichert den Text sofort, **Wohnung ist bereit** speichert ihn mit. Noch nicht gespeicherter Text bleibt stehen, auch wenn die Seite nach einem Foto neu lädt.
- **Wohnung ist bereit:** meldet die Reinigung ab. Solange Punkte offen sind, steht direkt über dem Knopf in Rot „Noch 12 Punkte offen. Abschließen geht erst, wenn alles erledigt ist.“ und darunter der Link **Zum nächsten offenen Punkt**. Tippt die Reinigungskraft trotzdem auf den Knopf, springt die Seite zum ersten offenen Punkt und rahmt ihn rot ein (ohne JavaScript: roter Kasten oben „Noch nicht fertig“ mit Links zu den offenen Punkten). Nach der Fertigmeldung lässt sich die Checkliste nur noch ansehen.

Nur die eingetragene Reinigungskraft sieht und bearbeitet die Checkliste ihrer Schicht. Bei abgesagten Schichten ist sie geschlossen.

## Erledigte Reinigung ansehen (Vermieter)

- **Schichten**-Liste: Spalte **Checkliste** mit „12 von 40“ oder „Bereit“, bei gemeldeten Mängeln rot mit „· 2 Mängel“.
- **Schicht bearbeiten:** Bereich **Checkliste** mit jedem Punkt, Sollzeit, Mangel, Uhrzeit des Häkchens (deutsche Zeit), wer abgehakt hat, und den Fotos. Darüber stehen Zeitpunkt der Fertigmeldung und die Mängel und Hinweise.
- Die Fertigmeldung steht außerdem im **Protokoll**.

Eine Benachrichtigung per Push oder WhatsApp bei der Fertigmeldung folgt mit dem Modul Benachrichtigungen.

## Fotos und Datenschutz

Referenzfotos und Fotos der Reinigungskräfte liegen auf der privaten Disk (`storage/app/private/checklists`) und werden nur über die App ausgeliefert: Referenzfotos an die Admins der Firma und die Reinigungskräfte des Mietobjekts, Schichtfotos an die Reinigungskraft der Schicht und die Admins der Firma. Wird ein Punkt gelöscht oder sein Foto ersetzt, wird die alte Datei gelöscht. Für Backups gehört das Volume mit `storage/app/private` dazu.
