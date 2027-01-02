# Schichten

Eine **Schicht** ist ein Reinigungstermin in einem Mietobjekt: Datum, Beginn, Ende und optional die Reinigungskraft. Vermieter planen Schichten im Admin-Bereich, Reinigungskräfte sehen und übernehmen sie auf dem Handy.

Schichten werden zunächst von Hand angelegt. Eine Anbindung an Buchungskalender oder einen Channel-Manager gibt es noch nicht.

## Status

| Status | Bedeutung |
|---|---|
| Offen | Noch niemand zuständig. Jede Reinigungskraft des Mietobjekts kann die Schicht übernehmen. |
| Übernommen | Eine Reinigungskraft ist eingetragen, vom Vermieter zugeteilt oder selbst übernommen. |
| Abgesagt | Die Schicht fällt aus, z. B. nach einer Stornierung oder wenn der Gast nicht anreist. |

Farben, gleich in der Handy-App und im Admin-Bereich: **Übernommen** steht in Lime (gelbgrün), eine fertige Checkliste als **Bereit** in Marineblau mit Lime-Schrift. Offene Schichten sind in der App weiß umrandet und im Admin-Bereich orange, abgesagte rot bzw. grau. Der Status steht immer auch als Wort da.

## Schicht anlegen (Vermieter)

Admin-Bereich → **Schichten** → **Neu**.

- **Mietobjekt:** nur aktive Mietobjekte der eigenen Firma. Plattform-Admins sehen alle Mietobjekte mit Firmennamen davor; die Firma der Schicht ergibt sich aus dem Mietobjekt.
- **Datum, Beginn, Ende:** in deutscher Zeit (Europe/Berlin). Das Ende muss am selben Tag nach dem Beginn liegen. Im Kalender ist der heutige Tag umrandet, der gewählte Tag dunkel hinterlegt.
- **Reinigungskraft:** leer lassen, damit die Schicht offen ist und auf dem Handy übernommen werden kann. Zur Auswahl stehen nur aktive Reinigungskräfte, die für das Mietobjekt zuständig sind (einzeln zugewiesen oder „Alle Mietobjekte“).
- **Hinweise:** optional, bis 2000 Zeichen, z. B. „Gästewechsel, Anreise 16:00“. Die Reinigungskraft sieht sie auf der Schicht-Karte.

## Ändern, absagen, löschen

Ein Klick auf die Schicht öffnet sie zum Bearbeiten; Absagen, Zurückholen und Löschen liegen hinter den drei Punkten rechts in der Zeile.

- **Bearbeiten:** Datum, Zeit, Mietobjekt, Reinigungskraft und Hinweise lassen sich jederzeit ändern. Wird die Reinigungskraft entfernt, ist die Schicht wieder offen.
- **Absagen:** mit optionalem Grund (bis 500 Zeichen). Die Schicht bleibt sichtbar; die eingetragene Reinigungskraft sieht sie mit „Abgesagt“ und dem Grund in ihrem Plan. Abgesagte Schichten lassen sich nicht bearbeiten.
- **Zurückholen:** macht eine Absage rückgängig, z. B. wenn der Gast doch kommt. Die Schicht ist dann wieder offen oder übernommen, je nachdem ob jemand eingetragen war.
- **Reinigungskraft gelöscht:** Ihre kommenden Schichten sind danach wieder offen.
- **Löschen:** nur für Fehleinträge. Häkchen, Mängel und Fotos der Schicht gehen dabei verloren, auch die Fotodateien. Für ausfallende Reinigungen besser **Absagen**, damit nachvollziehbar bleibt, was passiert ist.

Die Liste zeigt standardmäßig nur kommende Schichten (noch nicht beendet). Filter: Status, Mietobjekt, „Nur kommende Schichten“ ausschalten für die Vergangenheit.

## Schicht übernehmen (Reinigungskraft)

Auf dem Handy unter `/app`:

- **Deine Schichten:** eigene kommende Schichten, auch abgesagte mit Grund. **Checkliste öffnen** führt zur [Checkliste](Checklisten.md) der Wohnung; erledigte Schichten tragen „Bereit“.
- **Offene Schichten:** offene, noch nicht beendete Schichten in den eigenen Mietobjekten. Ein Tipp auf **Schicht übernehmen** trägt die Reinigungskraft ein. Bis die Antwort da ist, ist der Knopf gesperrt und zeigt „Wird übernommen ...“.
- **Adresse:** Ein Tipp auf die Adresse in der Schicht-Karte öffnet sie in der Karten-App des Handys (iPhone: Apple Karten, Android: die eingestellte Karten-App; an anderen Geräten Google Maps im Browser). Erst beim Tippen geht die Adresse an den Kartendienst. Ohne Straße und Ort am Mietobjekt fehlt die Zeile.

Tippen zwei Reinigungskräfte gleichzeitig, bekommt die Schicht nur die erste; die zweite sieht „Diese Schicht ist nicht mehr frei“. Eine übernommene Schicht gibt die Reinigungskraft über den Vermieter wieder ab.

Zeiten stehen im 24-Stunden-Format; innerhalb der nächsten Woche mit „Heute“, „Morgen“ oder dem Wochentag, sonst mit Datum.

## Übersicht (Kennzahlen)

Die Startseite des Admin-Bereichs (**Übersicht**) zeigt Vermietern die wichtigsten Zahlen zu ihren Schichten. Plattform-Admins sehen die Zahlen aller Firmen, Reinigungskräfte sehen den Admin-Bereich nicht. Die Zahlen aktualisieren sich jede Minute.

| Kennzahl | Bedeutung |
|---|---|
| Schichten heute | Heute beginnende Schichten (ohne abgesagte), darunter wie viele gerade laufen und wie viele erledigt sind. |
| Unbesetzt | Kommende offene Schichten ohne Reinigungskraft. Rot, wenn eine davon in den nächsten 48 Stunden beginnt. Ein Klick öffnet die offenen Schichten. |
| Ohne Abschluss | Vorbeigegangene Schichten, deren Checkliste nicht abgeschlossen wurde. Ein Klick öffnet sie in der Schichtliste (Filter „Nur vorbei ohne Abschluss“). |
| Erledigt im Monat | Im laufenden Kalendermonat abgeschlossene Schichten, darunter die Zahl der Schichten in den nächsten 7 Tagen. |

Darunter steht die Liste **Nächste Schichten**: alle nicht abgesagten Schichten bis einschließlich in 7 Tagen, mit Tag, Zeit, Mietobjekt, Reinigungskraft, Status und Stand der Checkliste. Ein Klick auf eine Zeile öffnet die Schicht. Solange in einer Schicht noch nichts abgehakt oder fotografiert ist, zählt die Spalte **Checkliste** die aktuelle Checkliste des Mietobjekts (z. B. „0 von 105“), auch wenn die Reinigungskraft die Schicht schon geöffnet hat. Danach zählt die Kopie der Schicht. Tage und Monate zählen in deutscher Zeit.

## Rechte

| Wer | Darf |
|---|---|
| Plattform-Admin | Schichten aller Firmen planen, ändern, absagen, löschen |
| Firmen-Admin | dasselbe für die eigene Firma |
| Reinigungskraft | eigene Schichten sehen, offene Schichten in den eigenen aktiven Mietobjekten übernehmen |

Die Prüfung läuft auf dem Server (`ShiftPolicy`, `ShiftService`), nicht nur über die Oberfläche. Das Übernehmen ist auf 20 Versuche pro Minute und Person begrenzt.

## Protokoll

Anlegen, Ändern, Absagen, Zurückholen und Löschen landen im **Protokoll**, ebenso jedes Übernehmen durch eine Reinigungskraft.

Die Tests stehen in `tests/Feature/ShiftTest.php` und für die Übersicht in `tests/Feature/DashboardTest.php`.
