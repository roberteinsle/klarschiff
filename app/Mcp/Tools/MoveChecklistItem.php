<?php

namespace App\Mcp\Tools;

use App\Models\ChecklistItem;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('move_checklist_item')]
#[Title('Punkt verschieben')]
#[Description('Verschiebt einen Punkt an eine andere Stelle der Checkliste (1 = ganz oben). Der Abschnitt bleibt; dafür update_checklist_item nutzen. Mit dry_run=true nur Vorschau.')]
#[IsIdempotent]
class MoveChecklistItem extends ChecklistTool
{
    public function handle(Request $request): ResponseFactory
    {
        $item = $this->item($request);
        $position = (int) $request->validate(['position' => ['required', 'integer', 'min:1']])['position'];
        $ids = $this->service()->orderWithMoved($item, $position);
        $at = (int) array_search($item->getKey(), $ids, true) + 1;

        if ($this->dryRun($request)) {
            $titles = ChecklistItem::query()->whereKey($ids)->pluck('title', 'id');

            return Response::structured([
                'dry_run' => true,
                'message' => __('Vorschau: „:title“ käme an Stelle :at. Nichts gespeichert.', ['title' => $item->title, 'at' => $at]),
                'order' => array_map(fn (int $id, int $index): array => ['position' => $index + 1, 'id' => $id, 'title' => $titles[$id]], $ids, array_keys($ids)),
            ]);
        }

        $this->service()->moveTo($this->access()->actor(), $item, $position);

        return Response::structured([
            'dry_run' => false,
            'message' => __('„:title“ ist jetzt Punkt :at in :property.', ['title' => $item->title, 'at' => $at, 'property' => $item->property->name]),
            'order' => $item->property->checklistItems()->get()
                ->map(fn (ChecklistItem $other): array => ['position' => $other->position, 'id' => $other->id, 'title' => $other->title])
                ->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()->required()->description('id des Punkts aus get_checklist.'),
            'position' => $schema->integer()->min(1)->required()->description('Neue Stelle (1 = ganz oben, größer als die Liste = ganz unten).'),
            'dry_run' => $this->dryRunSchema($schema),
        ];
    }
}
