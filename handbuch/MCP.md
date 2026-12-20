# MCP: Checklisten mit Claude bearbeiten

Klarschiff hat einen **MCP-Server** (Model Context Protocol). Damit kann ein KI-Assistent wie Claude die Checklisten der Mietobjekte lesen und ändern. Gedacht ist das für Vermieter, die Änderungswünsche lieber in einem Satz aufschreiben, als sie im Admin-Bereich einzutragen: „In der Wohnung Seeblick soll nach dem Bad noch ‚Handtuchhalter prüfen‘ kommen, mit Mangelmeldung.“ Claude sucht die Wohnung, zeigt eine Vorschau und speichert nach dem Okay.

## Was der MCP-Server kann

Version 1 bearbeitet **nur Checklisten-Vorlagen** einer Firma.

| Werkzeug | Was es tut |
|---|---|
| `list_properties` | Mietobjekte der Firma mit id und Zahl der Punkte |
| `get_checklist` | Checkliste eines Mietobjekts: alle Punkte mit id und Kennzeichen, dazu als Text im [Importformat](Checklisten.md#checkliste-importieren) |
| `add_checklist_item` | Punkt hinzufügen, am Ende oder an einer bestimmten Stelle |
| `update_checklist_item` | Text, Abschnitt, Hinweis oder Kennzeichen eines Punkts ändern; nur die genannten Felder ändern sich |
| `move_checklist_item` | Punkt an eine andere Stelle schieben |
| `delete_checklist_item` | Punkt löschen, samt Referenzfoto |
| `replace_checklist` | Ganze Checkliste ersetzen, wie der Import im Admin-Bereich |

Kennzeichen, die Claude setzen kann: **Zuerst erledigen**, **Nur jede n-te Reinigung**, **Mangel melden möglich**, **Foto nötig**, dazu Sollzeit und Erinnerung. Was sie bewirken, steht unter [Checklisten](Checklisten.md).

**Nicht** erreichbar sind Schichten, Mängel, Benutzer, Anmeldungen, SMTP-Zugänge und andere Firmen. Referenzfotos lassen sich über MCP nicht hochladen; beim Ersetzen der ganzen Liste behält ein Punkt mit gleichem Abschnitt und Text sein Foto.

### Vorschau und Protokoll

- Jedes ändernde Werkzeug kennt `dry_run`. Mit `dry_run=true` zeigt es nur, was passieren würde, und speichert nichts. Claude ist angewiesen, immer zuerst die Vorschau zu zeigen und erst nach dem Okay zu speichern.
- `replace_checklist` speichert nur mit ausdrücklichem `dry_run=false`; ohne Angabe ist es eine Vorschau.
- Jede Änderung steht im **Protokoll** des Admin-Bereichs, im Namen des Admins, der den Zugang erzeugt hat, mit dem Vermerk „über MCP: *Bezeichnung des Zugangs*“.
- Wie bei Änderungen im Admin-Bereich gilt: Reinigungen, in denen schon etwas abgehakt ist, behalten ihre Liste.

## Zugang erzeugen

Admin-Bereich → **MCP-Zugänge** → **Zugang erzeugen**.

1. **Bezeichnung** eingeben, z. B. „Claude Desktop“. Sie steht später im Protokoll.
2. Plattform-Admins wählen zusätzlich die **Firma**. Firmen-Admins erzeugen Zugänge immer für die eigene Firma.
3. Klarschiff zeigt den **Schlüssel** (beginnt mit `ksmcp_`) und die **Adresse** des MCP-Servers. Den Schlüssel sofort kopieren: Er wird nur dieses eine Mal angezeigt und nur als Prüfsumme gespeichert.

Ein Zugang gilt nur für **eine Firma** und nur, solange

- er nicht widerrufen ist,
- die Firma aktiv ist und
- der Admin, der ihn erzeugt hat, noch aktiver Admin dieser Firma ist (oder Plattform-Admin).

**Widerrufen:** in der Liste bei dem Zugang → **Widerrufen**. Claude kann danach sofort nichts mehr lesen oder ändern. Ein widerrufener Zugang lässt sich nicht wieder aktivieren; bei Bedarf einen neuen erzeugen. Die Spalte **Zuletzt benutzt** zeigt, ob ein Zugang noch gebraucht wird.

Den Schlüssel wie ein Passwort behandeln: nicht in Chats, E-Mails oder Dateien weitergeben. Ist er bekannt geworden, den Zugang widerrufen und einen neuen erzeugen.

## In Claude einrichten

Adresse des Servers: `https://<deine-domain>/mcp`, z. B. `https://klarschiff.example.com/mcp`. Der Schlüssel wird als Kopfzeile `Authorization: Bearer ksmcp_…` mitgeschickt.

### Claude Code

```bash
claude mcp add --transport http klarschiff https://klarschiff.example.com/mcp \
  --header "Authorization: Bearer ksmcp_…"
```

Danach in Claude Code `/mcp` aufrufen: „klarschiff“ sollte als verbunden erscheinen.

### Claude Desktop

Claude Desktop bindet den Server über das kleine Hilfsprogramm `mcp-remote` ein (braucht Node.js). Einstellungen → **Entwickler** → **Konfiguration bearbeiten** öffnet `claude_desktop_config.json`. Dort ergänzen:

```json
{
  "mcpServers": {
    "klarschiff": {
      "command": "npx",
      "args": [
        "-y", "mcp-remote", "https://klarschiff.example.com/mcp",
        "--header", "Authorization:${KLARSCHIFF_AUTH}"
      ],
      "env": {
        "KLARSCHIFF_AUTH": "Bearer ksmcp_…"
      }
    }
  }
}
```

Claude Desktop neu starten. Unter dem Eingabefeld erscheinen die Klarschiff-Werkzeuge.

### Claude im Browser und in der App (Connector)

Unter Einstellungen → **Connectors** → **Eigenen Connector hinzufügen** die Adresse eintragen. Der Schlüssel gehört in den Abschnitt **Request headers** (Name `Authorization`, Wert `Bearer ksmcp_…`). Diesen Abschnitt bietet Claude derzeit nur einem Teil der Organisationen an. Fehlt er, Claude Desktop oder Claude Code verwenden; eine Anmeldung per OAuth hat der MCP-Server in Version 1 noch nicht.

### Ausprobieren

> Welche Mietobjekte gibt es bei Klarschiff?

> Zeig mir die Checkliste von Seeblick.

> Füge in Seeblick nach „Bad putzen“ den Punkt „Handtuchhalter prüfen“ ein, mit Mangelmeldung.

Claude zeigt erst die Vorschau und fragt nach. Nach dem Speichern steht die Änderung im Admin-Bereich und im Protokoll.

## Für Betreiber

- Der Endpunkt `/mcp` liegt **bewusst außerhalb von `/admin`**: KI-Assistenten können Cloudflare Access nicht passieren. Geschützt ist er durch den Schlüssel; ohne gültigen Schlüssel antwortet er mit `401`. Wer Cloudflare Access für `/admin` nutzt (siehe [Installation](Installation.md)), muss für `/mcp` nichts einrichten.
- Rate-Limit: 60 Anfragen pro Minute je Schlüssel und 120 je IP-Adresse.
- Gespeichert wird nur die SHA-256-Prüfsumme des Schlüssels. Neue Umgebungsvariablen gibt es nicht.
- Wer keine MCP-Zugänge erzeugt, hat keinen nutzbaren Endpunkt.

## Für Entwickler

- Server: `app/Mcp/Servers/KlarschiffServer.php` (Paket `laravel/mcp`), Route in `routes/ai.php`. Neue Werkzeuge werden nur dort registriert.
- Werkzeuge in `app/Mcp/Tools`, gemeinsame Teile in `ChecklistTool`. Firma und handelnder Admin kommen immer aus dem Schlüssel (`App\Mcp\McpAccess`), nie aus den Argumenten. Änderungen laufen über `ChecklistService` mit denselben Prüfungen wie im Admin-Bereich.
- Schlüssel: `McpTokenService` (erzeugen, widerrufen, prüfen), Middleware `AuthenticateMcpToken`, Admin-Seite `McpTokenResource`.
- Tests: `tests/Feature/McpTest.php`.
