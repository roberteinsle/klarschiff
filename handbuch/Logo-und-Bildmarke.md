# Logo und Bildmarke

Die Bildmarke zeigt einen weißen Schiffsrumpf, über dem ein Haken in Lime als Segel steht: „klar Schiff“ und „erledigt“ in einem Zeichen. Farben und Schrift folgen den [Design-Vorgaben](https://github.com/roberteinsle/klarschiff/blob/main/docs/design.md): Marineblau `#102C40`, Lime `#DBFF00` (für alles, was geklärt ist, hier der Haken), Schriftzug in Inter Tight 700.

## Dateien

| Datei | Wofür |
|---|---|
| `public/favicon.svg` | Favicon und Bildmarke (64 × 64, abgerundete Ecken) |
| `public/favicon.ico` | Favicon für ältere Browser (16, 32, 48 px) |
| `public/icons/icon-192.png`, `icon-512.png` | PWA-Icons (volle Fläche, die Plattform rundet selbst) |
| `public/icons/icon-maskable-512.png` | Maskierbares PWA-Icon (Zeichen auf 80 %) |
| `public/icons/apple-touch-icon.png` | Icon für den iPhone-Homescreen (180 px) |
| `resources/brand/logo-mark.svg` | Bildmarke allein |
| `resources/brand/logo.svg` | Bildmarke mit Schriftzug, für hellen Grund |
| `resources/brand/logo-white.svg` | Bildmarke mit Schriftzug, für Marineblau |
| `resources/brand/social-preview.svg` | Quelle des Social-Bilds |
| `public/images/social-preview.png` | Social-Bild 1280 × 640 für GitHub, README und Open Graph |

Alle Schriftzüge in den SVGs sind in Pfade umgewandelt. Sie sehen deshalb überall gleich aus, auch ohne installierte Schrift.

## Neu erzeugen

```sh
npm install                                  # liefert @fontsource/inter und @fontsource/inter-tight
pip install fonttools brotli uharfbuzz
python3 scripts/build-brand.py               # SVGs (Logo, Favicon, Social-Bild)
scripts/build-icons.sh                       # PNG-Icons und favicon.ico (rsvg-convert, ImageMagick)
scripts/build-social-preview.sh              # social-preview.png (rsvg-convert)
```

## Social-Bild auf GitHub

GitHub übernimmt das Bild nicht aus dem Repository. Nach jeder Änderung `public/images/social-preview.png` unter *Settings → General → Social preview* hochladen.

## Einbinden in die App

```html
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<meta name="theme-color" content="#102c40">
<meta property="og:image" content="{{ url('/images/social-preview.png') }}">
```
