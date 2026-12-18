# Klarschiff – Doku

Diese Doku beschreibt Klarschiff für Vermieter, Reinigungskräfte, Betreiber und Entwickler. Sie ersetzt ein GitHub-Wiki: Jede Seite liegt hier als Markdown und wird im selben Commit wie die Änderung am Code nachgezogen.

## Für Betreiber

- [Installation](installation.md): Klarschiff mit Coolify oder Docker Compose betreiben, Konfiguration, Updates, Backups

## Für Entwickler

- [Entwicklung](entwicklung.md): Codespace, lokale Umgebung, Tests und Qualitätsprüfungen
- [Design-Vorgaben](design.md): Farben, Schrift, Komponenten, Ton
- [Logo und Bildmarke](branding.md): Logo-Dateien, Favicon, App-Icons, Social-Bild
- [Standards](STANDARDS.md): gemeinsame Regeln aller Apps (nicht von Hand ändern)

## Funktionen

- [Anmeldung](anmeldung.md): Passkeys, Anmeldelink per E-Mail, Sicherheit
- [Firmen, Mietobjekte und Rollen](firmen-und-rollen.md): Mandanten, Benutzer, Zuweisung der Reinigungskräfte, Protokoll
- [E-Mail-Versand](e-mail-versand.md): SMTP global und je Firma

Die Seiten zu Schichten, Checklisten und Vermieter-Übersicht entstehen mit den Modulen.

## Regel für diese Doku

- Jedes neue Modul bekommt eine eigene Seite hier und eine Zeile in der Tabelle „Funktionen“ der [README](../README.md).
- Ändert sich eine Funktion, Einstellung oder Umgebungsvariable, wird die passende Seite im selben Commit angepasst. Neue Umgebungsvariablen stehen zusätzlich in [Installation → Konfiguration](installation.md#konfiguration).
- Beispiele nur mit erfundenen Daten (Erika Mustermann, `example.com`).
