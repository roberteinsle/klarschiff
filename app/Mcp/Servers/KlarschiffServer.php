<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\AddChecklistItem;
use App\Mcp\Tools\DeleteChecklistItem;
use App\Mcp\Tools\GetChecklist;
use App\Mcp\Tools\ListProperties;
use App\Mcp\Tools\MoveChecklistItem;
use App\Mcp\Tools\ReplaceChecklist;
use App\Mcp\Tools\UpdateChecklistItem;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * MCP server for Claude and other AI assistants (route /mcp, routes/ai.php).
 * Version 1 edits checklist templates only; shifts, defects, users, logins
 * and mail settings are deliberately out of reach. New tools are registered
 * here and nowhere else.
 */
#[Name('Klarschiff')]
#[Version('1.0.0')]
#[Instructions(<<<'TEXT'
Klarschiff organisiert die Reinigung von Ferienwohnungen. Mit diesen Werkzeugen bearbeitest du die Checklisten-Vorlagen der Mietobjekte einer Firma.
Ablauf: list_properties → get_checklist → ändern. Vor jeder Änderung erst mit dry_run=true die Vorschau holen, dem Menschen zeigen und erst nach seinem Okay ohne dry_run speichern.
Änderungen gelten für künftige Reinigungen; bereits begonnene Reinigungen behalten ihre Liste. Jede Änderung steht im Protokoll der App.
TEXT)]
class KlarschiffServer extends Server
{
    protected array $tools = [
        ListProperties::class,
        GetChecklist::class,
        AddChecklistItem::class,
        UpdateChecklistItem::class,
        MoveChecklistItem::class,
        DeleteChecklistItem::class,
        ReplaceChecklist::class,
    ];
}
