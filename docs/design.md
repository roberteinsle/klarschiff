# Klarschiff – Design-Vorgaben

Dieses Dokument gibt dem Coding-Agent alles vor, was er für Aussehen, Bedienung und Ton der App braucht. Grundlage ist die Palette „Padel Club“, umgestellt auf „viel Weiß, Marineblau als Hauptfarbe, Lime für alles, was geklärt ist“.

## 1. Produkt in einem Satz

Klarschiff verbindet Vermieter von Ferienwohnungen (2 bis 30 Einheiten) mit ihren Reinigungskräften. Vermieter stellen Putzschichten aus Gästewechseln ein. Reinigungskräfte übernehmen sie auf dem Handy mit einem Tipp. Eine Checkliste pro Wohnung führt durch die Reinigung, mit Häkchen und auf Wunsch mit Fotos. Am Ende meldet Klarschiff: „Die Wohnung ist bereit für den nächsten Gast.“

Versprechen: keine WhatsApp-Zettelwirtschaft mehr, klare Zuständigkeiten, nachvollziehbare Qualität.

## 2. Grundprinzipien

1. **Mobil zuerst.** Jeder Bildschirm wird für 390 px Breite entworfen und erst danach breiter gemacht. Reinigungskräfte nutzen die App nur auf dem Handy, Vermieter meistens.
2. **Daumen-Bedienung.** Die wichtigste Aktion eines Bildschirms liegt unten, voll breit, mindestens 56 px hoch. Jede tippbare Fläche ist mindestens 48 × 48 px groß.
3. **Eine Hauptaktion pro Bildschirm.** Genau ein gefüllter Navy-Button. Alles andere ist ein umrandeter Button oder ein Link.
4. **Viel Weiß und Luft.** Lieber weniger Inhalt pro Bildschirm als enge Listen.
5. **Lime bedeutet „geklärt“.** Eine übernommene Schicht, ein erledigter Punkt, eine fertige Wohnung, eine Erfolgsmeldung. Offenes, Warnungen und Fehler bekommen nie Lime.
6. **Ruhig.** Keine Schatten, keine Verläufe, keine Animationen außer kurzen Übergängen (150 ms).

## 3. Farben

Verteilung: 60 % Weiß, 30 % Marineblau, 10 % Lime.

| Token | Hex | Wofür | Kontrast |
| --- | --- | --- | --- |
| `canvas` | `#F7FAFC` | Seitenhintergrund | – |
| `surface` | `#FFFFFF` | Karten, Listen, Eingabefelder | – |
| `navy` | `#102C40` | Kopfzeile, Haupt-Button, Überschriften, Fließtext | 13,8:1 auf canvas |
| `navy-hover` | `#0C2130` | Hover und gedrückter Zustand des Haupt-Buttons | – |
| `navy-soft` | `#2D4557` | Flächen innerhalb der Kopfzeile, z. B. ein Tagesumschalter (Text darauf Weiß) | – |
| `on-navy` | `#FFFFFF` | Schrift auf Navy | 14,4:1 |
| `muted` | `#5A6B78` | Nebentext, Uhrzeiten, Rahmen offener Checkboxen | 5,3:1 auf canvas |
| `line` | `#E1E7EC` | Kartenrahmen, Trennlinien in Listen | dekorativ |
| `lime` | `#DBFF00` | Geklärt: „Übernommen“-Badge, Häkchen-Fläche, Fortschritt, Haken im Logo, Text im „Bereit“-Badge (auf Navy) | – |
| `on-lime` | `#102C40` | Schrift und Häkchen auf Lime | 12,6:1 |
| `lime-soft` | `#F6FFBF` | Hintergrund einer fertigen Wohnung in Listen, Erfolgsmeldungen (mit Navy-Rand) | – |
| `danger` | `#B91C1C` | Fehler, Löschen, „Problem melden“ | 6,5:1 auf Weiß |

Pflichtregeln für Lime:

- Lime hebt sich auf Weiß kaum ab (1,15:1). Jede Lime-Fläche auf hellem Grund bekommt deshalb einen 1,5-px-Rand in `navy` oder steht auf einer Navy-Fläche.
- Der Fortschrittsbalken hat eine Spur in `navy` mit 12 % Deckkraft und eine Füllung in Lime mit Navy-Rand, oder er steht in der Navy-Kopfzeile.
- Lime nie als Textfarbe auf hellem Grund (auf Navy ist es erlaubt), nie für Buttons, nie für Warnungen.

Status-Farben für Schichten:

| Status | Hintergrund | Schrift | Rand |
| --- | --- | --- | --- |
| Offen | `#FFFFFF` | `navy` | 1,5 px `navy` |
| Übernommen | `lime` | `navy` | 1,5 px `navy` |
| In Arbeit | `#E8EEF2` | `navy` | – |
| Bereit (fertig) | `navy` | `lime`, mit ✓ | –; die Karte bekommt `lime-soft` |
| Problem | `#FDECEC` | `danger` | – |

Der Status steht immer als Wort im Badge, nie nur als Farbe.

## 4. Schrift

Zwei Schriften, selbst gehostet per npm. Kein Google Fonts (Datenschutz).

- `@fontsource/inter-tight` (Gewicht 600 und 700) für Überschriften, App-Name, Buttons
- `@fontsource/inter` (400 und 600) für alles andere

| Rolle | Schrift | Größe / Zeilenhöhe | Gewicht | Laufweite |
| --- | --- | --- | --- | --- |
| App-Name in der Kopfzeile | Inter Tight | 26 px / 1,1 | 700 | −0,02 em |
| Seitentitel | Inter Tight | 24 px / 1,2 | 700 | −0,02 em |
| Kartentitel (Wohnungsname) | Inter Tight | 19 px / 1,25 | 700 | −0,01 em |
| Abschnittstitel | Inter Tight | 17 px / 1,3 | 700 | normal |
| Fließtext, Checklisten-Punkte | Inter | 16 px / 1,5 | 400 | normal |
| Nebentext, Uhrzeit | Inter | 14 px / 1,4 | 400 | `tabular-nums` |
| Button | Inter Tight | 17 px | 700 | normal |
| Badge | Inter | 12 px | 700 | normal |

Mindestgröße für Text ist 14 px. Eingabefelder haben 16 px, damit iOS beim Tippen nicht hineinzoomt.

## 5. Abstände, Radien, Größen

Raster 4 px.

| Element | Wert |
| --- | --- |
| Seitenrand mobil | 18 px |
| Abstand zwischen Karten | 16 px |
| Karte | Innenabstand 16 px, Radius 18 px, Rahmen 1 px `line` |
| Haupt-Button | Höhe 56–60 px, voll breit, Radius 16 px |
| Umrandeter Button | Höhe 52 px, Rand 2 px `navy`, Radius 14 px |
| Checkbox | 28 × 28 px sichtbar, Tippfläche ganze Zeile, Radius 9 px, Rand 2 px |
| Checklisten-Zeile | mindestens 52 px hoch |
| Badge | Pille, Innenabstand 4 × 10 px |
| Kopfzeile | Navy-Fläche, Innenabstand 14 px oben (plus Safe-Area), 24 px seitlich und unten |
| Untere Aktion | klebt am unteren Rand mit `env(safe-area-inset-bottom)` |

## 6. Komponenten

**Kopfzeile:** Navy-Fläche, Bildmarke (36 px) und App-Name „Klarschiff“ in Weiß, darunter eine Begrüßung in Weiß mit 85 % Deckkraft („Moin, Erika. Heute zwei Wohnungen.“).

**Schicht-Karte (Reinigungskraft):** Badge „Neue Schicht“ (wie „Offen“: Weiß mit Navy-Rand), Wohnungsname, Zeile „Samstag · 10:00–14:00 · Gästewechsel“ in `muted`, die Adresse als Link in die Karten-App (Stecknadel-Symbol, 16 px, halbfett, unterstrichen, `navy`, mindestens 48 px hoch), darunter der umrandete Button „Schicht übernehmen“. Nach dem Tippen: kurze Bestätigung „Übernommen. Die Schicht steht in deinem Plan.“

**Checkliste:** Abschnittstitel mit Wohnungsname, Fortschrittsbalken, „3 von 5 erledigt“ in `muted`. Jede Zeile: Checkbox links, Text, rechts optional ein Kamera-Symbol für Punkte mit Foto. Erledigt: Checkbox in Lime mit Navy-Rand und Navy-Häkchen, Text in `muted` durchgestrichen. Die ganze Zeile ist tippbar.

**Foto-Punkt:** Tippen öffnet direkt die Kamera (`<input type="file" accept="image/*" capture="environment">`). Danach Vorschau als 64-px-Kachel in der Zeile.

**Abschluss-Button:** „Wohnung ist bereit“, Navy, voll breit, unten. Erst aktiv, wenn alle Pflichtpunkte erledigt sind. Vorher bleibt er sichtbar und sagt beim Tippen, was noch fehlt („Noch offen: Böden, Foto Wohnzimmer“), statt ausgegraut zu sein.

**Warten:** Jeder Knopf, der etwas abschickt, trägt `data-sending-text`: Nach dem Tippen ist er gesperrt und sagt, was passiert („Wird übernommen ...“, `resources/js/sending.js`). Beim Foto steht der Stand in Prozent in der Zeile. Fotokacheln haben bis zum Laden eine Fläche in `progress-track`. Keine drehenden Kreise, kein Schimmer, keine ganzseitige Ladeanzeige.

**Fertig-Bildschirm:** Große Lime-Fläche mit Navy-Rand und Häkchen, Text „Seeblick ist bereit für den nächsten Gast.“ Der Vermieter bekommt gleichzeitig eine Push-Nachricht mit demselben Satz.

**Vermieter-Übersicht:** Liste der Wohnungen. Jede Karte zeigt nächsten Gästewechsel, zuständige Person und Status-Badge. Fertige Wohnungen haben den Hintergrund `lime-soft`.

**Leerer Zustand:** Ruhiger Satz plus eine Aktion, z. B. „Heute ist nichts zu tun. Gut so.“

**Fokus:** Jedes bedienbare Element bekommt bei Tastaturfokus einen 3-px-Ring in `navy` mit 2 px Abstand (`focus-visible`), auf Navy-Flächen in `on-navy` (Klasse `on-navy`).

**Einstieg der Landingpage:** Navy über die volle Breite, „Klar Schiff“ in Lime, Haupt-Button in Weiß mit Navy-Schrift (`btn-primary-on-navy`), zweiter Button umrandet in Weiß. Unten eine flache Hafenszene nur aus den Tokens, ohne Verläufe und Animation.

## 7. Bildschirme (erste Version)

Reinigungskraft:

1. Heute: eigene Schichten des Tages, darunter offene Schichten zum Übernehmen
2. Offene Schichten: Liste mit „Schicht übernehmen“
3. Checkliste einer Wohnung mit Abschluss-Button
4. Fertig-Bestätigung

Vermieter:

1. Übersicht Wohnungen mit Status
2. Schicht anlegen (Wohnung, Datum, Uhrzeit, optional Person)
3. Checklisten-Vorlage pro Wohnung bearbeiten (Punkte, „Foto nötig“ ja/nein)
4. Abgeschlossene Reinigung ansehen (Häkchen mit Uhrzeit, Fotos)

Navigation mobil: untere Tab-Leiste mit höchstens 4 Einträgen, Symbol plus Wort.

## 8. Sprache und Ton

Norddeutsch, ruhig, verlässlich, freundlich. Keine Technik-Fachsprache.

- Anrede: „du“
- Begrüßung: „Moin“ (zu jeder Tageszeit)
- Kurze Sätze, Verb zuerst bei Buttons: „Schicht übernehmen“, „Foto machen“, „Wohnung ist bereit“
- Nicht: „Synchronisierung“, „Task“, „Workflow“, „Dashboard“, „erfolgreich“, Ausrufezeichen
- Fehler sagen, was passiert ist und was zu tun ist: „Das Foto ist nicht angekommen. Versuch es bitte noch einmal.“
- Zeiten immer im 24-Stunden-Format, Datum als Wochentag, wenn innerhalb der nächsten 7 Tage

## 9. Tailwind-4-Theme

Annahme: Laravel mit Blade und Tailwind 4 (wie in den anderen Projekten). In `resources/css/app.css`:

```css
@import '@fontsource/inter/400.css';
@import '@fontsource/inter/600.css';
@import '@fontsource/inter-tight/600.css';
@import '@fontsource/inter-tight/700.css';
@import 'tailwindcss';

@theme {
    --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
    --font-display: 'Inter Tight', 'Inter', ui-sans-serif, sans-serif;

    --color-canvas: #f7fafc;
    --color-surface: #ffffff;
    --color-navy: #102c40;
    --color-navy-hover: #0c2130;
    --color-navy-soft: #2d4557;
    --color-on-navy: #ffffff;
    --color-muted: #5a6b78;
    --color-line: #e1e7ec;
    --color-lime: #dbff00;
    --color-on-lime: #102c40;
    --color-lime-soft: #f6ffbf;
    --color-progress-track: #e8eef2;
    --color-danger: #b91c1c;
    --color-danger-soft: #fdecec;

    --radius-card: 18px;
    --radius-button: 16px;
    --radius-check: 9px;
}
```

PWA: `theme_color` und `<meta name="theme-color">` auf `#102c40`, `background_color` auf `#f7fafc`. Filament: `primary` ist Navy, `success` ist Lime (Badge wie in der App: Lime-Fläche, Navy-Schrift und -Rand), `ready` ist Navy mit Lime-Schrift für fertige Checklisten. Die Badge-Regeln stehen in `resources/views/filament/brand-styles.blade.php`, die Bildmarke steht oben links.

E-Mails: aufgebaut wie die Anmeldeseite, oben ein Navy-Balken mit Lime-Haken (Textzeichen) und App-Name in Weiß, darunter der Inhalt auf `canvas`. Theme `resources/views/mail/klarschiff.css`, Kopf `resources/views/vendor/mail/html/header.blade.php`, ohne Bilder. Mailprogramme kennen keine CSS-Variablen, deshalb stehen die Hex-Werte dort noch einmal; Farbänderungen an beiden Stellen nachziehen.

## 10. Abnahme

- Alle Farben aus den Tokens, kein Hex-Wert außerhalb von `app.css` (Ausnahme: E-Mail-Theme)
- Keine Anfragen an Google Fonts
- Jede Lime-Fläche auf hellem Grund hat einen Navy-Rand
- Hauptaktion unten, voll breit, mindestens 56 px; jede Tippfläche mindestens 48 px
- Pro Bildschirm genau ein gefüllter Navy-Button
- Status immer als Wort, nie nur Farbe
- Geprüft auf 390 px Breite, iPhone mit Notch (Safe-Area) und Android
- Kontrastprüfung (Lighthouse oder axe) ohne Fehler
- Texte entsprechen Abschnitt 8, keine Fachbegriffe
