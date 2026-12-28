# Firmen, Mietobjekte und Rollen

Klarschiff ist mandantenfähig: Eine Installation betreut mehrere Vermieter (**Firmen**). Die Daten der Firmen sind strikt getrennt.

## Rollen

| Rolle | Wer | Darf |
|---|---|---|
| Plattform-Admin | Betreiber der Installation | Firmen anlegen und deaktivieren, alle Benutzer und Mietobjekte verwalten, globalen SMTP-Zugang pflegen, Firmen-Admins anlegen |
| Firmen-Admin | Vermieter | Eigene Firma bearbeiten, Mietobjekte anlegen, Reinigungskräfte anlegen und zuweisen, [Schichten](Schichten.md) planen, SMTP-Zugang der Firma pflegen |
| Reinigungskraft | Putzkraft | Sich anmelden, eigene Schichten sehen und offene [Schichten](Schichten.md) in den zugewiesenen Mietobjekten übernehmen. Checklisten folgen |

Plattform- und Firmen-Admins arbeiten im Admin-Bereich unter `/admin`. Reinigungskräfte haben dort keinen Zutritt, sie nutzen die Handy-Oberfläche unter `/app`.

Der Admin-Bereich funktioniert auch am Handy: Auf schmalen Bildschirmen zeigen die Listen (Mietobjekte, Schichten, Benutzer, Firmen, E-Mail-Versand, Protokoll, Checklisten) jeden Eintrag als Karte mit dem Namen fett und den wichtigsten Angaben darunter statt einer breiten Tabelle. Ein Tipp auf die Zeile öffnet den Eintrag, weitere Aktionen (Löschen, Absagen, Anmelden als …) liegen hinter den drei Punkten rechts. Suche und Filter funktionieren wie am Computer.

Niemand kann die eigene Rolle ändern, sich selbst deaktivieren oder sich selbst löschen. Firmen-Admins können keine anderen Firmen-Admins bearbeiten und keine Admin-Rollen vergeben.

## Firmen

Admin-Bereich → **Firmen** (für Firmen-Admins: **Meine Firma**). Felder: Name, Kurzname (nur Plattform-Admin), E-Mail, Telefon, Anschrift, Aktiv.

Eine Firma mit Benutzern oder Mietobjekten lässt sich nicht löschen, nur **deaktivieren**. Dann kann sich niemand dieser Firma mehr anmelden. Wer noch angemeldet ist, wird beim nächsten Aufruf abgemeldet.

## Mietobjekte

Admin-Bereich → **Mietobjekte**. Felder: Name (je Firma eindeutig), Anschrift, Hinweise, Aktiv. Plattform-Admins wählen beim Anlegen die Firma; sie lässt sich danach nicht mehr ändern. Firmen-Admins legen Mietobjekte immer in ihrer eigenen Firma an.

Im Abschnitt **Reinigungskräfte** werden Putzkräfte der Firma einzeln zugewiesen.

**Löschen** entfernt auch alle Schichten des Mietobjekts samt Häkchen, Mängeln und Fotos und seine Checkliste. Der Dialog nennt vorher die Anzahl. Wird die Wohnung nur nicht mehr geplant, reicht es, **Aktiv** auszuschalten.

## Benutzer

Admin-Bereich → **Benutzer**. Jedes Profil hat Profilbild, Name, E-Mail (eindeutig, wird kleingeschrieben gespeichert), Telefon, Rolle, Firma und „Aktiv“. Benutzer bearbeiten ihr eigenes Profil über das Benutzermenü → **Profil**.

Profilbilder: JPG, PNG oder WebP bis 2 MB. Sie liegen auf einer privaten Ablage und werden nur angemeldeten Benutzern derselben Firma (und Plattform-Admins) ausgeliefert. Ohne Bild zeigt Klarschiff die Initialen, ohne externen Dienst.

### Konto löschen

Reinigungskräfte und Firmen-Admins können die Löschung ihres Kontos selbst anfragen: unter **Konto löschen** (Reinigungskräfte unten auf der Startseite, Admins im Benutzermenü). Die Anfrage geht per E-Mail an die Admins der Firma, bei Firmen-Admins an die Plattform-Admins. In der Benutzerliste steht dann „Löschung angefragt“, dazu gibt es einen Filter. Bis zur Löschung lässt sich die Anfrage zurücknehmen.

Gelöscht wird weiterhin durch einen Admin: Benutzer öffnen → **Löschen**. Damit verschwinden

- Konto, Passkeys, Anmeldelinks und Zuweisungen,
- Name, E-Mail, Telefon und Profilbild aus den Protokoll-Einträgen zu diesem Konto (dort steht dann `***`),
- alle Profilbild-Dateien der Person, auch frühere.

Die Protokoll-Einträge selbst und frühere Schichten mit Häkchen, Fotos und Bemerkungen bleiben ohne Namen erhalten, kommende Schichten sind wieder offen. Reste aus Löschungen vor dieser Version (Namen im Protokoll, Profilbilder, Fotos gelöschter Schichten und Wohnungen) entfernt das Update einmalig; im Protokoll steht dann ein Eintrag „bereinigt“ mit der Anzahl.

## Reinigungskräfte zuweisen

Zwei Wege, beide im Benutzerprofil der Reinigungskraft unter **Mietobjekte** oder beim Mietobjekt:

- **Einzelne Mietobjekte:** genau die ausgewählten Wohnungen.
- **Alle Mietobjekte der Firma, auch künftige:** Die Reinigungskraft ist für jede Wohnung der Firma zuständig, auch für später angelegte. Einzelzuweisungen werden dann entfernt.

Zuweisungen über Firmengrenzen hinweg sind nicht möglich.

Die Spalte **Reinigungskräfte** in der Liste der Mietobjekte zählt alle aktiven Reinigungskräfte, die in der Wohnung arbeiten dürfen: die einzeln zugewiesenen und die mit „Alle Mietobjekte der Firma“. Deaktivierte Reinigungskräfte zählen nicht mit.

Die Spalte **Checks** daneben zeigt, wie viele Punkte die [Checkliste](Checklisten.md) des Mietobjekts hat. So fällt sofort auf, wo noch keine Liste angelegt ist.

## Als Benutzer anmelden

Admins können sich zum Testen als ein anderer Benutzer anmelden, ohne sich ab- und wieder anzumelden: in **Benutzer** bei der Zeile über die drei Punkte **Anmelden als** wählen. Danach sieht man die App genau so wie diese Person, als Reinigungskraft also die Handy-Ansicht, als Firmen-Admin den Admin-Bereich mit den Daten dieser Firma.

Solange man als jemand anderes unterwegs ist, steht oben eine gelbgrüne Leiste „Du bist als … angemeldet“ mit dem Knopf **Zurück zu meinem Konto**. Er führt zurück in die eigene Benutzerliste.

- Plattform-Admins können sich als jeden aktiven Benutzer anmelden, der kein Plattform-Admin ist.
- Firmen-Admins können sich nur als aktive Reinigungskräfte der eigenen Firma anmelden.
- In dieser Zeit lassen sich die Passkeys der anderen Person weder anlegen noch löschen.
- Beginn und Ende landen im Protokoll, mit dem Admin als Auslöser.
- Wer sich in dieser Zeit abmeldet, ist ganz abgemeldet.

## Protokoll

Admin-Bereich → **Protokoll**. Jede Änderung an Firmen, Mietobjekten, Schichten, Benutzern und SMTP-Zugängen wird mit Zeit, Person und geänderten Feldern festgehalten. Passwörter und Schlüssel erscheinen dort nur als `***`. Firmen-Admins sehen nur die Einträge ihrer Firma.

Die Tests zu den Rechten stehen in `tests/Feature/Admin/RolesTest.php`.
