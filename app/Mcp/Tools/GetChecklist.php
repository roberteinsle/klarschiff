<?php

namespace App\Mcp\Tools;

use App\Models\ChecklistItem;
use App\Services\ChecklistImporter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_checklist')]
#[Title('Checkliste lesen')]
#[Description('Liest die Checkliste eines Mietobjekts: alle Punkte in Reihenfolge mit id und Kennzeichen, dazu dieselbe Liste als Text im Importformat (für replace_checklist).')]
#[IsReadOnly]
class GetChecklist extends ChecklistTool
{
    public function handle(Request $request, ChecklistImporter $importer): ResponseFactory
    {
        $property = $this->property($request);
        $items = $property->checklistItems()->get();

        return Response::structured([
            'property' => ['id' => $property->id, 'name' => $property->name],
            'items' => $items->map(fn (ChecklistItem $item): array => $this->present($item))->all(),
            'text' => $items->isEmpty() ? '' : $importer->format($items),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'property_id' => $schema->integer()->required()->description('id aus list_properties.'),
        ];
    }
}
