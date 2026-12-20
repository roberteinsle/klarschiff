<?php

namespace App\Mcp\Tools;

use App\Services\ChecklistService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update_checklist_item')]
#[Title('Punkt ändern')]
#[Description('Ändert einen Punkt der Checkliste: Text, Abschnitt, Hinweis oder Kennzeichen (zuerst erledigen, alle X Reinigungen, Mangel möglich, Fotopflicht, Richtzeit, Erinnerung). Nur die angegebenen Felder ändern sich; null leert ein Feld. Mit dry_run=true nur Vorschau.')]
#[IsIdempotent]
class UpdateChecklistItem extends ChecklistTool
{
    public function handle(Request $request): ResponseFactory
    {
        $item = $this->item($request);
        $given = $this->givenFields($request);

        if ($given === []) {
            throw ValidationException::withMessages(['title' => __('Bitte gib an, was sich ändern soll.')]);
        }

        $current = $item->only(ChecklistService::FIELDS);
        $merged = array_merge($current, $given);
        $valid = $this->service()->validate($merged);

        $changes = [];
        foreach (self::EDITABLE as $field) {
            if ($valid[$field] !== $current[$field]) {
                $changes[$field] = ['from' => $current[$field], 'to' => $valid[$field]];
            }
        }

        if ($this->dryRun($request)) {
            return Response::structured([
                'dry_run' => true,
                'message' => $changes === []
                    ? __('Vorschau: An „:title“ würde sich nichts ändern.', ['title' => $item->title])
                    : __('Vorschau: „:title“ in :property würde sich so ändern. Nichts gespeichert.', ['title' => $item->title, 'property' => $item->property->name]),
                'changes' => (object) $changes,
            ]);
        }

        $this->service()->update($this->access()->actor(), $item, $merged);

        return Response::structured([
            'dry_run' => false,
            'message' => $changes === []
                ? __('An „:title“ hat sich nichts geändert.', ['title' => $item->title])
                : __('„:title“ in :property ist geändert.', ['title' => $item->title, 'property' => $item->property->name]),
            'changes' => (object) $changes,
            'item' => $this->present($item->refresh()),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()->required()->description('id des Punkts aus get_checklist.'),
            ...$this->fieldSchema($schema, false),
            'dry_run' => $this->dryRunSchema($schema),
        ];
    }
}
