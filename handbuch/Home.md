# Klarschiff

**Klarschiff** organisiert die Reinigung von Ferienwohnungen. Vermieter stellen Putzschichten aus ihren Gästewechseln ein, Reinigungskräfte übernehmen sie auf dem Handy mit einem Tipp und haken vor Ort eine Checkliste ab. Am Ende meldet Klarschiff: „Die Wohnung ist bereit für den nächsten Gast.“ Eine Installation bedient mehrere Vermieter, jeder sieht nur seine eigenen Wohnungen, Schichten und Reinigungskräfte. Die Bedienung ist für das Handy gemacht, die Anmeldung läuft ohne Passwort über Passkey oder einen Link per E-Mail. Oberfläche und E-Mails sind deutsch.

Dieses Wiki beschreibt, was Klarschiff kann und wie es eingerichtet wird – für Betreiber, Vermieter, Reinigungskräfte und Entwickler. Es wird aus dem Ordner [`handbuch/`](https://github.com/roberteinsle/klarschiff/tree/main/handbuch) im Repository erzeugt; Änderungen bitte dort, nicht im Wiki.

> **Stand:** Klarschiff ist in Entwicklung. Schichten lassen sich planen und übernehmen, Checklisten je Mietobjekt anlegen und in der Schicht abhaken.

## Einstieg
- [Installation](Installation.md) – UpCloud-Konto, Server, Coolify, Datenbank, Autodeploy, Updates und Sicherungen
- [Konfiguration](Konfiguration.md) – Umgebungsvariablen
- [Anmeldung](Anmeldung.md) – Passkeys und Link per E-Mail, ohne Passwort
- [Einladungen](Einladungen.md) – wer ein Konto als Vermieter bekommt
- [Impressum und Datenschutz](Impressum-und-Datenschutz.md) – Angaben des Betreibers im Admin-Bereich

## Funktionen
| Bereich | Wofür | Wer |
|---|---|---|
| [Schichten](Schichten.md) | Putzschichten je Mietobjekt planen, ändern und absagen; offene Schichten auf dem Handy übernehmen; Kennzahlen auf der Übersicht | Plattform-Admin, Firmen-Admin, Reinigungskraft |
| [Checklisten](Checklisten.md) | Checkliste je Mietobjekt mit Abschnitten, Hinweisen, Referenzfotos und Fotopflicht; Import aus Datei; in der Schicht abhaken und „Wohnung ist bereit“ melden | Plattform-Admin, Firmen-Admin, Reinigungskraft |
| [MCP](MCP.md) | Checklisten per Claude lesen und ändern: Zugang je Firma, Vorschau vor jeder Änderung, Protokoll | Plattform-Admin, Firmen-Admin |
| [Firmen, Mietobjekte und Rollen](Firmen-Mietobjekte-und-Rollen.md) | Mandanten (Vermieter), ihre Wohnungen, Benutzer und welche Reinigungskraft welche Wohnung betreut; Änderungsprotokoll | Plattform-Admin, Firmen-Admin |
| [E-Mail-Versand](E-Mail-Versand.md) | SMTP-Zugang global und je Firma | Plattform-Admin, Firmen-Admin |
| [Landingpage](Landingpage.md) | Öffentliche Startseite mit zwei Wegen: Einladung anfragen oder selbst hosten | – |
| [Einladungen](Einladungen.md) | Anfragen von Vermietern ansehen, einladen oder ablehnen; Registrierung offen, nur mit Einladung oder geschlossen | Plattform-Admin |
| [Impressum und Datenschutz](Impressum-und-Datenschutz.md) | Pflichtseiten und Nutzungsbedingungen aus den Angaben des Betreibers | Plattform-Admin |

## Für Entwickler
- [Entwicklung](Entwicklung.md) – Codespace, Tests, Qualitätsprüfungen, Doku-Regeln
- [Logo und Bildmarke](Logo-und-Bildmarke.md) – Logo, Favicon, App-Icons, Social-Bild
- [Design-Vorgaben](https://github.com/roberteinsle/klarschiff/blob/main/docs/design.md) – Farben, Schrift, Komponenten, Ton

Fehler und Wünsche: [Issues](https://github.com/roberteinsle/klarschiff/issues) · Lizenz: [AGPL-3.0](https://github.com/roberteinsle/klarschiff/blob/main/LICENSE)
