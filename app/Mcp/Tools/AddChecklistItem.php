<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('add_checklist_item')]
#[Title('Punkt hinzufügen')]
#[Description('Fügt der Checkliste eines Mietobjekts einen Punkt hinzu, am Ende oder an einer bestimmten Stelle. Mit dry_run=true nur Vorschau.')]
class AddChecklistItem extends ChecklistTool
{
    public function handle(Request $request): ResponseFactory
    {
        $property = $this->property($request);
        $position = $request->validate(['position' => ['nullable', 'integer', 'min:1']])['position'] ?? null;
        $fields = $this->givenFields($request);
        $valid = $this->service()->validate($fields);

        if ($this->dryRun($request)) {
            $count = $property->checklistItems()->count();
            $at = $position === null ? $count + 1 : min((int) $position, $count + 1);

            return Response::structured([
                'dry_run' => true,
                'message' => __('Vorschau: „:title“ käme in :property an Stelle :at. Nichts gespeichert.', ['title' => $valid['title'], 'property' => $property->name, 'at' => $at]),
                'item' => ['position' => $at, ...$valid],
            ]);
        }

        $item = $this->service()->insertAt($this->access()->actor(), $property, $fields, $position === null ? null : (int) $position);

        return Response::structured([
            'dry_run' => false,
            'message' => __('„:title“ ist jetzt Punkt :at in :property.', ['title' => $item->title, 'at' => $item->position, 'property' => $property->name]),
            'item' => $this->present($item),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'property_id' => $schema->integer()->required()->description('id aus list_properties.'),
            ...$this->fieldSchema($schema, true),
            'position' => $schema->integer()->min(1)->description('Stelle in der Liste (1 = ganz oben). Ohne Angabe: am Ende.'),
            'dry_run' => $this->dryRunSchema($schema),
        ];
    }
}
