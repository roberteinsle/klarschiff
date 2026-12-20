<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_checklist_item')]
#[Title('Punkt löschen')]
#[Description('Löscht einen Punkt aus der Checkliste, samt Referenzfoto. Laufende Reinigungen behalten ihre Kopie. Mit dry_run=true nur Vorschau.')]
#[IsDestructive]
class DeleteChecklistItem extends ChecklistTool
{
    public function handle(Request $request): ResponseFactory
    {
        $item = $this->item($request);
        $data = $this->present($item);
        $photo = $item->reference_photo_path !== null ? ' '.__('Das Referenzfoto wird mit gelöscht.') : '';

        if ($this->dryRun($request)) {
            return Response::structured([
                'dry_run' => true,
                'message' => __('Vorschau: „:title“ würde aus :property gelöscht. Nichts gespeichert.', ['title' => $item->title, 'property' => $item->property->name]).$photo,
                'item' => $data,
            ]);
        }

        $property = $item->property->name;
        $this->service()->delete($this->access()->actor(), $item);

        return Response::structured([
            'dry_run' => false,
            'message' => __('„:title“ ist aus :property gelöscht.', ['title' => $data['title'], 'property' => $property]),
            'item' => $data,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()->required()->description('id des Punkts aus get_checklist.'),
            'dry_run' => $this->dryRunSchema($schema),
        ];
    }
}
